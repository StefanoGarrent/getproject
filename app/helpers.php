<?php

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
