<?php

namespace Database\Seeders;

use App\Models\Kasbon;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Data contoh untuk percobaan: php artisan db:seed --class=DemoSeeder */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Data contoh tidak boleh diisi di server production.');
        }
        if (Project::exists()) {
            $this->command?->info('Sudah ada project, data contoh tidak ditambahkan.');

            return;
        }

        $this->call(AccountSeeder::class);
        $manager = User::where('role', User::MANAGER)->orderBy('id')->firstOrFail();
        $joko = User::where('role', User::TEKNISI)->orderBy('id')->firstOrFail();
        $by = ['created_by' => $joko->id];

        $event = $this->project($manager, $joko, 'Event Musik Akhir Tahun', 'SMA Harapan Bangsa', '052/PNW/II/2026', 12_000_000, 5_000_000);
        $stage = $this->project($manager, $joko, 'Sound System & Panggung', 'PT Contoh Sejahtera', '070/PNW/IV/2026', 15_000_000, 0);

        $first = $this->kasbon($event, $joko, '2026-12-08', 3_000_000, 'Operasional event dan belanja barang');
        $second = $this->kasbon($stage, $joko, '2026-12-10', 1_500_000, 'Sewa dan lampu panggung');

        foreach ([
            [$event, $first, '2026-12-10', 'Kabel XLR 10m', 6, 85_000, 'Toko Elektronik Jaya'],
            [$event, $first, '2026-12-10', 'Stand mikrofon', 4, 150_000, 'Toko Elektronik Jaya'],
            [$stage, $second, '2026-12-12', 'Lampu stage LED', 8, 175_000, 'Cahaya Mandiri'],
        ] as [$project, $kasbon, $date, $item, $qty, $price, $supplier]) {
            $project->purchases()->create($by + compact('date', 'item', 'qty', 'supplier') + [
                'kasbon_id' => $kasbon->id, 'unit_price' => $price, 'total' => $qty * $price,
            ]);
        }

        $event->expenses()->create($by + ['kasbon_id' => $first->id, 'date' => '2026-12-11', 'category' => 'Transport', 'description' => 'Sewa mobil angkut alat', 'amount' => 600_000]);
        $stage->expenses()->create($by + ['kasbon_id' => $second->id, 'date' => '2026-12-13', 'category' => 'Transport', 'description' => 'Sewa pickup angkut lampu', 'amount' => 250_000]);

        $event->services()->create(['created_by' => $manager->id, 'date' => '2026-12-15', 'service' => 'Fotografer & videografer', 'vendor' => 'Rama Production', 'amount' => 2_500_000, 'status' => 'belum']);
        $stage->services()->create(['created_by' => $manager->id, 'date' => '2026-12-16', 'service' => 'Teknisi panggung', 'vendor' => 'Tim Teknis Mandiri', 'amount' => 2_200_000, 'status' => 'lunas']);
    }

    private function project(User $manager, User $pic, string $name, string $client, string $po, int $value, int $limit): Project
    {
        return Project::create([
            'reg_no' => Project::nextRegNo(), 'po_no' => $po, 'name' => $name, 'client' => $client, 'pic_user_id' => $pic->id,
            'value' => $value, 'kasbon_limit' => $limit, 'letter_date' => '2026-12-01', 'start_date' => '2026-12-05', 'created_by' => $manager->id,
        ]);
    }

    private function kasbon(Project $project, User $holder, string $date, int $amount, string $notes): Kasbon
    {
        return $project->kasbons()->create([
            'user_id' => $holder->id, 'holder_name' => $holder->name, 'created_by' => $holder->id,
        ] + compact('date', 'amount', 'notes'));
    }
}
