<?php

namespace Database\Factories;

use App\Models\Expense;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Expense> */
class ExpenseFactory extends Factory
{
    public function definition(): array
    {
        return [
            'date' => '2026-12-01',
            'project_id' => Project::factory(),
            'category' => 'Transport', 'description' => 'Bensin', 'amount' => 100_000,
            'created_by' => fn (array $a) => Project::find($a['project_id'])->pic_user_id,
        ];
    }
}
