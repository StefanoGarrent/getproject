<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\KasbonReturn;
use App\Models\Project;
use App\Services\Recap;
use Tests\TestCase;

class KasbonReturnTest extends TestCase
{
    private function payload(int $amount, array $changes = []): array
    {
        return $changes + ['date' => '2026-12-20', 'amount' => $amount, 'notes' => 'Tunai'];
    }

    private function spend($kasbon, int $amount): void
    {
        Expense::factory()->create(['project_id' => $kasbon->project_id, 'kasbon_id' => $kasbon->id, 'amount' => $amount]);
    }

    public function test_return_reduces_the_balance_and_never_exceeds_it(): void
    {
        $k = $this->kasbon(['amount' => 1_000_000, 'date' => '2026-12-10']);
        $this->spend($k, 600_000);
        $this->actingAs($this->manager)->post("/kasbon/{$k->id}/pengembalian", $this->payload(400_001))->assertSessionHasErrors(['amount' => 'Sisa kas bon ini hanya Rp 400.000.']);
        $this->post("/kasbon/{$k->id}/pengembalian", $this->payload(150_000))->assertSessionHasNoErrors();
        $this->assertSame([150_000, 250_000, 0], [$k->fresh()->returned, $k->fresh()->remaining, $k->fresh()->over]);
        $this->get("/kasbon/{$k->id}")->assertOk()->assertSee('Pengembalian sisa')->assertSee('Dewi')->assertSee('Rp 250.000');
        $this->post("/kasbon/{$k->id}/pengembalian", $this->payload(250_000))->assertSessionHasNoErrors();
        $this->post("/kasbon/{$k->id}/pengembalian", $this->payload(1))->assertSessionHasErrors(['amount' => 'Kas bon ini sudah tidak punya sisa.']);
        $this->get("/kasbon/{$k->id}")->assertDontSee('Catat pengembalian');

        // Belanja yang baru dicatat setelah uangnya dikembalikan berarti memakai uang sendiri.
        $this->spend($k, 50_000);
        $this->assertSame([0, 50_000], [$k->fresh()->remaining, $k->fresh()->over]);

        $r = KasbonReturn::where('amount', 250_000)->sole();
        $this->delete("/kasbon/{$k->id}/pengembalian/{$r->id}")->assertSessionHasNoErrors();
        $this->assertSame([200_000, 0], [$k->fresh()->remaining, $k->fresh()->over]);
    }

    public function test_bad_input_is_rejected(): void
    {
        $k = $this->kasbon(['amount' => 1_000, 'date' => '2026-12-10']);
        $lain = $this->kasbon(['amount' => 1_000, 'date' => '2026-12-10']);
        $this->actingAs($this->manager);
        foreach ([0, -1, '1.5', 'abc'] as $amount) {
            $this->post("/kasbon/{$k->id}/pengembalian", ['amount' => $amount] + $this->payload(1))->assertSessionHasErrors('amount');
        }
        foreach (['2026-12-09', '2026-12-24', '2026-02-31'] as $date) {
            $this->post("/kasbon/{$k->id}/pengembalian", $this->payload(1, ['date' => $date]))->assertSessionHasErrors('date');
        }
        $this->post('/kasbon/999/pengembalian', $this->payload(1))->assertNotFound();
        $this->post("/kasbon/{$lain->id}/pengembalian", $this->payload(1));
        $this->delete("/kasbon/{$k->id}/pengembalian/".KasbonReturn::sole()->id)->assertNotFound(); // milik kas bon lain
        $this->assertSame(1, KasbonReturn::count());
    }

    public function test_technician_sees_returns_but_cannot_record_them(): void
    {
        $k = $this->kasbon(['amount' => 1_000, 'date' => '2026-12-10']);
        $this->actingAs($this->joko)->post("/kasbon/{$k->id}/pengembalian", $this->payload(500))->assertForbidden();
        $this->get("/kasbon/{$k->id}")->assertOk()->assertDontSee('Catat pengembalian');
        $this->actingAs($this->manager)->post("/kasbon/{$k->id}/pengembalian", $this->payload(500));
        $this->actingAs($this->joko)->get("/kasbon/{$k->id}")->assertSee('Pengembalian sisa')->assertDontSee('Hapus');
        $this->delete("/kasbon/{$k->id}/pengembalian/".KasbonReturn::sole()->id)->assertForbidden();
        $this->get('/')->assertOk()->assertSee('Dikembalikan');
    }

    public function test_returned_money_frees_the_project_limit(): void
    {
        $this->project->update(['kasbon_limit' => 1_000]);
        $k = $this->kasbon(['amount' => 1_000, 'date' => '2026-12-10', 'user_id' => $this->joko->id, 'created_by' => $this->joko->id]);
        $baru = ['project_id' => $this->project->id, 'date' => '2026-12-21', 'amount' => 400];
        $this->actingAs($this->joko)->post('/kasbon', $baru)->assertSessionHasErrors('amount');
        $this->actingAs($this->manager)->post("/kasbon/{$k->id}/pengembalian", $this->payload(400))->assertSessionHasNoErrors();
        $this->assertSame(400, app(Recap::class)->technician($this->joko)['projects'][0]['limit_left']);
        $this->actingAs($this->joko)->get('/kasbon/baru')->assertOk()->assertSee('Rp 400');
        $this->post('/kasbon', ['amount' => 401] + $baru)->assertSessionHasErrors('amount');
        $this->post('/kasbon', $baru)->assertSessionHasNoErrors();
        // Kas bon lama tidak bisa dinaikkan lagi, dan tidak bisa diturunkan di bawah yang sudah dikembalikan.
        $isi = ['project_id' => $this->project->id, 'date' => '2026-12-10'];
        $this->actingAs($this->manager)->put("/kasbon/{$k->id}", $isi + ['amount' => 1_001])->assertSessionHasErrors('amount');
        $this->put("/kasbon/{$k->id}", $isi + ['amount' => 399])->assertSessionHasErrors('amount');
        $this->put("/kasbon/{$k->id}", $isi + ['amount' => 900])->assertSessionHasNoErrors();
    }

    public function test_kasbon_with_a_return_is_protected_and_reports_agree(): void
    {
        $k = $this->kasbon(['amount' => 1_000, 'date' => '2026-12-10', 'user_id' => $this->joko->id, 'created_by' => $this->joko->id]);
        $this->actingAs($this->manager)->post("/kasbon/{$k->id}/pengembalian", $this->payload(300));
        $this->delete("/kasbon/{$k->id}")->assertSessionHas('error');
        $lain = Project::factory()->for($this->joko, 'pic')->create();
        $this->put("/kasbon/{$k->id}", ['project_id' => $lain->id, 'date' => '2026-12-10', 'amount' => 1_000])->assertSessionHasErrors('project_id');
        $this->actingAs($this->joko)->put("/kasbon/{$k->id}", ['project_id' => $this->project->id, 'date' => '2026-12-10', 'amount' => 2_000])->assertSessionHasErrors('amount');
        $this->assertTrue($this->manager->hasRecords());

        $this->actingAs($this->manager);
        $recap = app(Recap::class)->manager();
        $this->assertSame([300, 700], [$recap['totals']['returned'], $recap['totals']['remaining']]);
        $this->assertSame(0, $recap['totals']['out']); // pengembalian bukan pengeluaran project
        foreach (['/', '/kasbon', "/project/{$this->project->id}", "/laporan?project_id={$this->project->id}", '/laporan/cetak'] as $u) {
            $this->get($u)->assertOk()->assertSee('Rp 300');
        }
        $this->assertStringContainsString('dikembalikan Rp 300, sisa Rp 700', $this->get('/laporan/csv')->streamedContent());
        $this->assertStringContainsString('1000;0;300;700;0', str_replace([',', '"'], [';', ''], $this->get('/kasbon/csv')->streamedContent()));
    }
}
