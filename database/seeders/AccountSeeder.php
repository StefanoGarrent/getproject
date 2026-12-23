<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Akun awal. Tidak berbuat apa-apa jika sudah ada akun. */
class AccountSeeder extends Seeder
{
    public function run(): void
    {
        if (User::exists()) {
            $this->command?->info('Sudah ada akun, akun awal tidak dibuat lagi.');

            return;
        }

        foreach ([
            ['manager', 'Manager', User::MANAGER, config('getproject.manager_password')],
            ['joko', 'Joko', User::TEKNISI, config('getproject.teknisi_password')],
        ] as [$username, $name, $role, $password]) {
            $generated = blank($password);
            $password = $generated ? Str::password(14, symbols: false) : $password;
            User::create(compact('username', 'name', 'role', 'password') + ['is_active' => true]);

            if ($generated) {
                $this->command?->warn("Password awal {$username}: {$password} (catat sekarang, tidak ditampilkan lagi)");
            }
        }
    }
}
