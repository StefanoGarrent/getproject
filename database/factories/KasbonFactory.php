<?php

namespace Database\Factories;

use App\Models\Kasbon;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Kasbon> */
class KasbonFactory extends Factory
{
    /** Pemegang dan pembuat mengikuti penanggung jawab project. */
    public function definition(): array
    {
        return [
            'date' => '2026-12-01',
            'project_id' => Project::factory(),
            'user_id' => fn (array $a) => Project::find($a['project_id'])->pic_user_id,
            'holder_name' => fn (array $a) => Project::find($a['project_id'])->pic->name,
            'amount' => 1_000_000,
            'created_by' => fn (array $a) => $a['user_id'],
        ];
    }
}
