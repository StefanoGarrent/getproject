<?php

return [
    'manager_password' => env('MANAGER_PASSWORD'),
    'teknisi_password' => env('TEKNISI_PASSWORD'),

    // Batas wajar satu nilai uang, supaya salah ketik tidak merusak rekap.
    'max_money' => 999_999_999_999,
];
