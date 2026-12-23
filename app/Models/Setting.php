<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Profil perusahaan untuk kop faktur dan laporan. */
class Setting extends Model
{
    public const COMPANY = [
        'company_name' => '', 'company_tagline' => '', 'company_address' => '', 'company_phone' => '',
        'company_email' => '', 'company_npwp' => '', 'bank_name' => '', 'bank_account' => '', 'bank_holder' => '',
        'tax_percent' => '0', 'payment_terms' => 'Pembayaran paling lambat 14 hari setelah faktur diterima.',
    ];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $guarded = [];

    /** @return array<string, string> */
    public static function company(): array
    {
        $saved = static::whereIn('key', array_keys(self::COMPANY))->pluck('value', 'key')
            ->filter(fn (?string $value) => filled($value))->all();

        return $saved + self::COMPANY;
    }
}
