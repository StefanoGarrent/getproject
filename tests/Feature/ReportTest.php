<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Project;
use App\Models\Purchase;
use App\Models\Service;
use App\Services\RealizationReport;
use App\Services\Recap;
use Tests\TestCase;

class ReportTest extends TestCase
{
    private Project $other;

    protected function setUp(): void
    {
        parent::setUp();
        $this->other = Project::factory()->create(['name' => 'Festival Lain', 'value' => 1_000_000]);
        $kasbon = $this->kasbon(['amount' => 100_000]);
        $base = ['project_id' => $this->project->id];
        Purchase::factory()->create($base + ['kasbon_id' => $kasbon->id, 'item' => 'Lampu', 'date' => '2026-12-03']);
        Expense::factory()->create($base + ['kasbon_id' => $kasbon->id, 'amount' => 50_000, 'description' => '=1+1']);
        Expense::factory()->create($base + ['amount' => 25_000, 'description' => 'Tanpa kas bon', 'category' => 'Sewa', 'created_by' => $this->manager->id]);
        Service::factory()->create($base + ['service' => 'Desain', 'amount' => 300_000]);
        $this->kasbon(['project_id' => $this->other->id, 'amount' => 70_000]);
    }

    private function csv(string $url): array
    {
        $content = $this->get($url)->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}", $content);

        return array_map(fn ($line) => str_getcsv($line, escape: ''), array_filter(explode("\r\n", substr($content, 3)), fn ($l) => $l !== ''));
    }

    public function test_report_matches_dashboard(): void
    {
        $report = app(RealizationReport::class);
        $totals = $report->sum($report->build());
        $recap = app(Recap::class)->manager()['totals'];
        foreach (['value', 'purchases', 'expenses', 'services', 'out', 'profit', 'margin', 'requested', 'spent', 'returned', 'remaining', 'over'] as $key) {
            $this->assertEquals($recap[$key], $totals[$key], $key);
        }
        $this->assertSame([50_000, 100_000, 70_000, 50_000], [$totals['expenses_kasbon'], $totals['purchases_kasbon'], $totals['remaining'], $totals['over']]);
    }

    public function test_pages_show_who_held_the_money(): void
    {
        $this->actingAs($this->manager);
        $this->get('/laporan')->assertOk()->assertSee('Panggung')->assertSee('Festival Lain');
        $one = '?project_id='.$this->project->id;
        $this->get("/laporan$one")->assertOk()->assertSeeInOrder(['Lampu', 'Joko', 'Rp 100.000']);
        $this->get("/laporan/cetak$one")->assertOk()->assertSeeInOrder(['Lampu', 'Joko', 'Rp 100.000'])->assertDontSee('Festival Lain');
        $this->get('/laporan/cetak')->assertOk()->assertSee('Festival Lain');
        $this->get('/laporan?project_id=999999')->assertNotFound();
        foreach (['project_id[]=1', 'project_id=abc', 'project_id=0', 'project_id=99999999999999999999'] as $query) {
            $this->get("/laporan?$query")->assertOk();
        }
    }

    public function test_report_csv_is_complete_and_safe(): void
    {
        $this->actingAs($this->manager);
        $rows = $this->csv('/laporan/csv?project_id='.$this->project->id);
        $this->assertContains([$this->project->reg_no, 'Panggung', '', 'Operasional', '2026-12-01', "'=1+1", 'Transport', 'Joko', '50000'], $rows);
        $last = end($rows);
        $this->assertSame(['77777777', '475000', '77302777'], array_slice($last, 4, 3));
        $this->assertStringNotContainsString('Festival Lain', json_encode($rows));
        $this->assertStringContainsString('Festival Lain', json_encode($this->csv('/laporan/csv')));
    }

    public function test_list_exports_follow_filters(): void
    {
        $this->actingAs($this->manager);
        $this->assertCount(3, $this->csv('/operasional/csv'));
        $sewa = $this->csv('/operasional/csv?category=Sewa');
        $this->assertSame(['Tanpa kas bon', '25000', ''], array_slice($sewa[1], 4));
        $this->assertCount(2, $this->csv('/kasbon/csv?project_id='.$this->project->id));
        $this->assertSame(['100000', '150000', '0', '0', '50000'], array_slice($this->csv('/kasbon/csv?q=Panggung')[1], 4, 5));
        $this->assertSame(['Lampu', '1', '100000', '100000'], array_slice($this->csv('/pembelian/csv')[1], 3, 4));
        $this->assertSame('Belum Bayar', $this->csv('/jasa/csv')[1][6]);
        $this->assertCount(2, $this->csv('/project/csv?q=Festival'));
    }

    public function test_technician_has_no_access(): void
    {
        $this->actingAs($this->joko);
        foreach (['/laporan', '/laporan/cetak', '/laporan/csv', '/project/csv', '/kasbon/csv', '/pembelian/csv', '/operasional/csv', '/jasa/csv'] as $url) {
            $this->get($url)->assertForbidden();
        }
        foreach (['/', '/kasbon', '/pembelian', '/operasional', '/project'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Ekspor CSV')->assertDontSee('Laporan');
        }
    }
}
