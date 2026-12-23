<?php

namespace App\Services;

use RuntimeException;
use Smalot\PdfParser\Config;
use Smalot\PdfParser\Parser;
use Throwable;
use ZipArchive;

/** Membaca berkas penawaran dan mengambil data untuk formulir project. */
class LetterReader
{
    public const EXTENSIONS = ['pdf', 'docx', 'txt', 'md', 'csv'];

    /** Isi DOCX setelah dibuka tidak boleh lebih besar dari ini (20 MB). */
    private const MAX_DOCUMENT_BYTES = 20_971_520;

    private const MONTHS = ['jan', 'feb', 'mar', 'apr', 'mei', 'jun', 'jul', 'agu', 'sep', 'okt', 'nov', 'des'];

    /**
     * @return array{reg_no: string, po_no: string, letter_date: string, name: string, client: string, value: ?int}
     *
     * @throws RuntimeException jika berkas tidak bisa dibaca
     */
    public function read(string $path, string $extension): array
    {
        $text = match ($extension) {
            'pdf' => $this->pdf($path),
            'docx' => $this->docx($path),
            default => (string) file_get_contents($path),
        };

        return $this->fields($this->utf8($text));
    }

    private function pdf(string $path): string
    {
        $config = new Config;
        $config->setRetainImageContent(false);
        $config->setDecodeMemoryLimit(50 * 1024 * 1024);

        try {
            return (new Parser([], $config))->parseFile($path)->getText();
        } catch (Throwable $e) {
            throw new RuntimeException('PDF ini tidak bisa dibaca. Mungkin rusak atau dikunci dengan password.', previous: $e);
        }
    }

    private function docx(string $path): string
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('Berkas DOCX ini rusak atau bukan DOCX.');
        }

        $size = $zip->statName('word/document.xml')['size'] ?? 0;
        $xml = $size > 0 && $size <= self::MAX_DOCUMENT_BYTES ? $zip->getFromName('word/document.xml', self::MAX_DOCUMENT_BYTES) : false;
        $zip->close();

        if ($xml === false) {
            throw new RuntimeException('Isi dokumen DOCX tidak bisa dibaca.');
        }

        $xml = preg_replace(['/<w:tab\/>/', '/<w:br[^>]*\/>/', '/<\/w:p>/', '/<[^>]+>/'], ["\t", "\n", "\n", ''], $xml);

        return html_entity_decode($xml, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private function utf8(string $text): string
    {
        return mb_check_encoding($text, 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
    }

    private function fields(string $text): array
    {
        $lines = array_values(array_filter(array_map(
            fn (string $line) => trim(preg_replace('/[\s\x{FEFF}\x00]+/u', ' ', $line)),
            preg_split('/\R/u', $text)
        ), fn (string $line) => $line !== ''));

        $find = function (string ...$patterns) use ($lines): string {
            foreach ($patterns as $pattern) {
                foreach ($lines as $line) {
                    if (preg_match($pattern, $line, $m) && trim($m[1]) !== '') {
                        return trim($m[1]);
                    }
                }
            }

            return '';
        };

        $number = $find(
            '/^(?:nomor|no\.?)\s*(?:po|penawaran|surat penawaran)\s*[:.]\s*(.+)$/iu',
            '/^(?:nomor|no\.?|nomor surat|no\.?\s*surat|ref(?:erensi)?)\s*[:.]\s*(.+)$/iu',
            '/^(?:nomor|no\.?|nomor surat)\s+(?!registrasi)(.+)$/iu',
        );
        if ($number === '' && preg_match('#\b\d{1,4}\s*/\s*[A-Za-z0-9.\-]+\s*/\s*[A-Za-z0-9.\-/]+#u', implode("\n", $lines), $m)) {
            $number = preg_replace('/\s+/', '', $m[0]);
        }

        return [
            'reg_no' => mb_substr($find('/^(?:nomor|no\.?|kode)\s*registrasi(?:\s*project)?\s*[:.]\s*(.+)$/iu'), 0, 100),
            'po_no' => mb_substr($number, 0, 100),
            'letter_date' => $this->date($find('/^(?:tanggal|tgl\.?|tanggal surat)\s*[:.]\s*(.+)$/iu', '/^(?:tanggal|tgl\.?)\s+(.+)$/iu')),
            'name' => mb_substr($find('/^(?:perihal|hal)\s*[:.]\s*(.+)$/iu', '/^(?:perihal|hal)\s+(.+)$/iu'), 0, 200),
            'client' => mb_substr($this->client($lines), 0, 200),
            'value' => $this->value($lines),
        ];
    }

    /** Nama setelah "Kepada Yth.", di baris yang sama atau baris berikutnya. */
    private function client(array $lines): string
    {
        foreach ($lines as $i => $line) {
            if (! preg_match('/^(kepada|yth)\b/iu', $line)) {
                continue;
            }
            $rest = trim(preg_replace('/^(kepada\s*yth\.?|kepada|yth\.?)\s*[:.]?\s*/iu', '', $line));
            if ($rest !== '') {
                return $rest;
            }
            $next = $lines[$i + 1] ?? '';
            if ($next !== '' && ! preg_match('/^(di\s|di$|kepada|yth)/iu', $next)) {
                return $next;
            }
        }

        return '';
    }

    /** Angka rupiah, mengutamakan baris yang memuat kata "total". */
    private function value(array $lines): ?int
    {
        $money = array_filter($lines, fn (string $line) => preg_match('/\brp\.?\s*\d/iu', $line));
        $line = current(array_filter($money, fn (string $line) => preg_match('/total/iu', $line))) ?: current($money);

        return $line && preg_match('/\brp\.?\s*([\d.,]+)/iu', $line, $m) ? $this->money($m[1]) : null;
    }

    private function money(string $raw): ?int
    {
        $number = rtrim($raw, '.,');
        $number = match (true) {
            (bool) preg_match('/^\d{1,3}([.,])\d{3}(\1\d{3})*$/', $number) => str_replace(['.', ','], '', $number),
            (bool) preg_match('/^\d{1,3}(,\d{3})+\.\d{1,2}$/', $number) => str_replace(',', '', $number),
            str_contains($number, ',') => str_replace(',', '.', str_replace('.', '', $number)),
            default => $number,
        };

        return is_numeric($number) && $number <= config('getproject.max_money') ? (int) round((float) $number) : null;
    }

    private function date(string $raw): string
    {
        $text = mb_strtolower($raw);
        [$y, $m, $d] = [0, 0, 0];

        if (preg_match('/(\d{1,2})\s+([a-z]+)\s+(\d{4})/', $text, $p)) {
            $month = strtr(substr($p[2], 0, 3), ['ags' => 'agu', 'aug' => 'agu', 'oct' => 'okt', 'dec' => 'des', 'may' => 'mei']);
            [$y, $m, $d] = [(int) $p[3], (int) array_search($month, self::MONTHS, true) + (in_array($month, self::MONTHS, true) ? 1 : 0), (int) $p[1]];
        } elseif (preg_match('#(\d{4})[-/](\d{1,2})[-/](\d{1,2})#', $text, $p)) {
            [$y, $m, $d] = [(int) $p[1], (int) $p[2], (int) $p[3]];
        } elseif (preg_match('#(\d{1,2})[-/](\d{1,2})[-/](\d{4})#', $text, $p)) {
            [$y, $m, $d] = [(int) $p[3], (int) $p[2], (int) $p[1]];
        }

        return checkdate($m, $d, max($y, 1)) && $y >= 1900 ? sprintf('%04d-%02d-%02d', $y, $m, $d) : '';
    }
}
