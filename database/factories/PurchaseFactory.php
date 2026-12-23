<?php

namespace Database\Factories;

use App\Models\Purchase;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Purchase> */
class PurchaseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => '2026-12-01',
            'project_id' => Project::factory(),
            'item' => 'Kabel', 'qty' => 1, 'unit_price' => 100_000,
            'total' => fn (array $a) => (int) round($a['qty'] * $a['unit_price']),
            'created_by' => fn (array $a) => Project::find($a['project_id'])->pic_user_id,
        ];
    }
}
