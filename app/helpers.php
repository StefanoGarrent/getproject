<?php

use Carbon\CarbonImmutable;

/** 1500000 menjadi "Rp 1.500.000". */
function rupiah(int|float|null $amount): string
{
    $amount = (int) round($amount ?? 0);

    return ($amount < 0 ? '-' : '').'Rp '.number_format(abs($amount), 0, ',', '.');
}

/** "2.50" menjadi "2,5" dan "3.00" menjadi "3". */
function jumlah(string|int|float $qty): string
{
    return rtrim(rtrim(number_format((float) $qty, 2, ',', '.'), '0'), ',');
}

/** 5550000 menjadi "Lima juta lima ratus lima puluh ribu rupiah". */
function terbilang(int $amount): string
{
    $units = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    $words = function (int $n) use (&$words, $units): string {
        return match (true) {
            $n < 12 => $units[$n],
            $n < 20 => $words($n - 10).' belas',
            $n < 100 => $words(intdiv($n, 10)).' puluh '.$words($n % 10),
            $n < 200 => 'seratus '.$words($n - 100),
            $n < 1000 => $words(intdiv($n, 100)).' ratus '.$words($n % 100),
            $n < 2000 => 'seribu '.$words($n - 1000),
            $n < 10 ** 6 => $words(intdiv($n, 1000)).' ribu '.$words($n % 1000),
            $n < 10 ** 9 => $words(intdiv($n, 10 ** 6)).' juta '.$words($n % 10 ** 6),
            $n < 10 ** 12 => $words(intdiv($n, 10 ** 9)).' miliar '.$words($n % 10 ** 9),
            default => $words(intdiv($n, 10 ** 12)).' triliun '.$words($n % 10 ** 12),
        };
    };

    $text = trim(preg_replace('/\s+/', ' ', $words(abs($amount))));

    return ucfirst($text === '' ? 'nol' : $text).' rupiah';
}

/** 2026-12-05 menjadi "5 Desember 2026". */
function tanggal(?DateTimeInterface $date): string
{
    return $date ? CarbonImmutable::instance($date)->locale('id')->translatedFormat('j F Y') : '-';
}
