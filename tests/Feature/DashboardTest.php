<?php

namespace Tests\Feature;

use App\Models\Kasbon;
use App\Models\Project;
use App\Models\User;
use App\Services\Recap;
use Database\Seeders\DemoSeeder;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    public function test_whole_flow_reaches_manager_dashboard(): void
    {
        $this->project->delete();
        $this->actingAs($this->manager)->post('/project', ['name' => 'Konser', 'po_no' => 'PO-9', 'pic_user_id' => $this->joko->id, 'value' => 10_000_000]);
        $project = Project::sole();

        $this->actingAs($this->joko)->post('/kasbon', ['project_id' => $project->id, 'date' => '2026-12-10', 'amount' => 2_000_000]);
        $base = ['project_id' => $project->id, 'kasbon_id' => Kasbon::sole()->id, 'date' => '2026-12-11'];
        $this->post('/pembelian', $base + ['item' => 'Lampu', 'qty' => 3, 'unit_price' => 200_000]);
        $this->post('/operasional', $base + ['category' => 'Sewa', 'description' => 'Pickup', 'amount' => 400_000]);
        $this->actingAs($this->manager)->post('/jasa', ['project_id' => $project->id, 'date' => '2026-12-12', 'service' => 'Teknisi', 'amount' => 1_500_000, 'status' => 'belum']);

        $totals = app(Recap::class)->manager()['totals'];
        $this->assertEquals([
            'value' => 10_000_000, 'purchases' => 600_000, 'expenses' => 400_000, 'services' => 1_500_000, 'unpaid' => 1_500_000,
            'out' => 2_500_000, 'profit' => 7_500_000, 'margin' => 75.0,
            'requested' => 2_000_000, 'spent' => 1_000_000, 'returned' => 0, 'remaining' => 1_000_000, 'over' => 0,
        ], $totals);
        $this->get('/')->assertOk()->assertSee('Rp 7.500.000')->assertSee('75,0%')->assertSee('Konser');
    }

    public function test_overspent_kasbon_does_not_hide_someone_elses_balance(): void
    {
        $budi = User::factory()->create(['name' => 'Budi']);
        $second = Project::factory()->for($budi, 'pic')->create();
        $a = $this->kasbon(['amount' => 100]);
        $this->kasbon(['amount' => 100, 'project_id' => $second->id]);
        $a->expenses()->create(['date' => '2026-12-01', 'project_id' => $this->project->id, 'category' => 'Sewa', 'description' => 'x', 'amount' => 250, 'created_by' => $this->joko->id]);

        $recap = app(Recap::class)->manager();
        $this->assertSame([100, 150], [$recap['totals']['remaining'], $recap['totals']['over']]);
        $this->assertSame([['Budi', 100, 0], ['Joko', 0, 150]], $recap['holders']->map(fn ($h) => [$h['name'], $h['remaining'], $h['over']])->all());
        foreach (['value', 'purchases', 'expenses', 'services', 'out', 'profit'] as $key) {
            $this->assertSame($recap['totals'][$key], $recap['projects']->sum($key));
        }
    }

    public function test_technician_dashboard_counts_only_own_kasbon(): void
    {
        $this->project->update(['kasbon_limit' => 1_000_000]);
        $this->kasbon(['amount' => 300_000]);
        $this->kasbon(['amount' => 200_000, 'user_id' => User::factory()->create()->id]);
        $this->kasbon(['amount' => 999_000, 'project_id' => Project::factory()->create()->id, 'user_id' => $this->joko->id]);

        $recap = app(Recap::class)->technician($this->joko);
        $this->assertSame(300_000, $recap['totals']['requested']);
        $this->assertSame(500_000, $recap['projects'][0]['limit_left']);
        $this->assertStringNotContainsString('77777777', json_encode($recap));
        $this->actingAs($this->joko)->get('/')->assertOk()->assertSee('Rp 300.000')->assertSee('Ajukan kas bon');
        $this->actingAs(User::factory()->create())->get('/')->assertSee('Anda belum ditunjuk sebagai penanggung jawab project.');
    }

    public function test_empty_application_opens(): void
    {
        $this->project->delete();
        $this->actingAs($this->manager)->get('/')->assertOk()->assertSee('Belum ada project');
    }

    public function test_demo_data_fills_once_and_never_in_production(): void
    {
        $this->project->delete();
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertSame(2, Project::count());
        $this->assertSame(['remaining' => 1_290_000, 'over' => 150_000], array_intersect_key(app(Recap::class)->manager()['totals'], ['remaining' => 0, 'over' => 0]));

        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        (new DemoSeeder)->run();
    }
}
