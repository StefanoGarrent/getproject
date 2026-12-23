<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /**
     * @param  list<string>  $header
     * @param  iterable<array<int, string|int|float|null>>  $rows
     */
    public function download(string $name, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // supaya Excel membaca huruf dengan benar
            $this->write($out, $header);
            foreach ($rows as $row) {
                $this->write($out, $row);
            }
            fclose($out);
        }, $name.'-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @param  resource  $out */
    private function write($out, array $row): void
    {
        fputcsv($out, array_map($this->safe(...), $row), escape: '', eol: "\r\n");
    }

    /** Teks yang diawali tanda rumus diberi kutip tunggal agar tidak dijalankan Excel. */
    private function safe(string|int|float|null $value): string|int|float|null
    {
        return is_string($value) && preg_match('/^\s*[=+\-@]/u', $value) ? "'".$value : $value;
    }
}
