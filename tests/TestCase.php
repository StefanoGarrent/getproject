<?php

namespace Tests;

use App\Models\Kasbon;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected User $manager;

    protected User $joko;

    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        // Tes mengosongkan database; jangan pernah menyentuh database kerja.
        if (config('database.connections.mysql.database') !== 'getproject_test') {
            throw new RuntimeException('Tes hanya boleh memakai database getproject_test.');
        }

        $this->withoutVite();
        $this->travelTo('2026-12-23 09:00:00');
        $this->manager = User::factory()->manager()->create(['name' => 'Dewi', 'username' => 'manager']);
        $this->joko = User::factory()->create(['name' => 'Joko', 'username' => 'joko']);
        $this->project = Project::factory()->for($this->joko, 'pic')->create(['name' => 'Panggung', 'value' => 77_777_777]);
    }

    protected function kasbon(array $attributes = []): Kasbon
    {
        return Kasbon::factory()->create($attributes + ['project_id' => $this->project->id]);
    }
}
