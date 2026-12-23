<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Service> */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => '2026-12-01',
            'project_id' => Project::factory(),
            'service' => 'Desain', 'amount' => 100_000, 'status' => 'belum',
            'created_by' => fn (array $a) => Project::find($a['project_id'])->pic_user_id,
        ];
    }
}
