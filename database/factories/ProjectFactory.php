<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Project> */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'reg_no' => fake()->unique()->numerify('TES-#####'),
            'po_no' => fake()->numerify('PO-####'),
            'name' => fake()->words(3, true),
            'pic_user_id' => User::factory(),
            'value' => 10_000_000,
            'kasbon_limit' => 0,
            'created_by' => User::factory()->manager(),
        ];
    }
}
