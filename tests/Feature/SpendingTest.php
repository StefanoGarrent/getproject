<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Project;
use App\Models\Purchase;
use App\Models\Service;
use App\Models\User;
use Tests\TestCase;

class SpendingTest extends TestCase
{
    private function purchase(array $changes = []): array
    {
        return $changes + ['project_id' => $this->project->id, 'date' => '2026-12-10', 'item' => 'Kabel', 'qty' => 2, 'unit_price' => 50_000];
    }

    private function expense(array $changes = []): array
    {
        return $changes + ['project_id' => $this->project->id, 'date' => '2026-12-10', 'category' => 'Transport', 'description' => 'Bensin', 'amount' => 40_000];
    }

    public function test_technician_must_spend_from_own_kasbon_of_same_project(): void
    {
        $own = $this->kasbon();
        $otherProject = $this->kasbon(['project_id' => Project::factory()->for($this->joko, 'pic')->create()->id]);
        $notHis = $this->kasbon(['user_id' => User::factory()->create()->id, 'created_by' => $this->manager->id]);
        $this->actingAs($this->joko);

        foreach ([null, $otherProject->id, $notHis->id, 999_999] as $id) {
            $this->post('/pembelian', $this->purchase(['kasbon_id' => $id]))->assertSessionHasErrors('kasbon_id');
            $this->post('/operasional', $this->expense(['kasbon_id' => $id]))->assertSessionHasErrors('kasbon_id');
        }
        $this->post('/pembelian', $this->purchase(['kasbon_id' => $own->id]))->assertSessionHasNoErrors();
        $this->post('/operasional', $this->expense(['kasbon_id' => $own->id]))->assertSessionHasNoErrors();
        $this->assertSame(140_000, $own->fresh()->spent);
        $this->assertSame([1, 1], [Purchase::count(), Expense::count()]);

        $foreign = Project::factory()->create();
        $this->post('/pembelian', $this->purchase(['project_id' => $foreign->id]))->assertNotFound();
        $this->post('/operasional', $this->expense(['project_id' => $foreign->id]))->assertNotFound();
    }

    public function test_manager_may_leave_kasbon_empty_but_not_mix_projects(): void
    {
        $other = $this->kasbon(['project_id' => Project::factory()->create()->id]);
        $this->actingAs($this->manager);
        $this->post('/pembelian', $this->purchase())->assertSessionHasNoErrors();
        $this->post('/operasional', $this->expense())->assertSessionHasNoErrors();
        $this->post('/pembelian', $this->purchase(['kasbon_id' => $other->id]))->assertSessionHasErrors('kasbon_id');
        $this->post('/operasional', $this->expense(['kasbon_id' => $other->id]))->assertSessionHasErrors('kasbon_id');
        $this->post('/operasional', $this->expense(['project_id' => '']))->assertSessionHasErrors('project_id');
    }

    public function test_overspending_is_accepted_and_shown(): void
    {
        $kasbon = $this->kasbon(['amount' => 100_000]);
        $this->actingAs($this->joko)->post('/operasional', $this->expense(['kasbon_id' => $kasbon->id, 'amount' => 130_000]))->assertSessionHasNoErrors();
        $kasbon->refresh();
        $this->assertSame([0, 30_000], [$kasbon->remaining, $kasbon->over]);
        $this->get("/kasbon/{$kasbon->id}")->assertSee('Kelebihan')->assertSee('Rp 30.000');
    }

    public function test_total_is_exact_and_bounded(): void
    {
        $this->actingAs($this->manager);
        $this->post('/pembelian', $this->purchase(['qty' => '2.5', 'unit_price' => 1001]))->assertSessionHasNoErrors();
        $this->assertSame(2503, Purchase::sole()->total);
        $this->get('/pembelian')->assertSee('2,5');
        $this->post('/pembelian', $this->purchase(['qty' => 1_000_000, 'unit_price' => 999_999_999_999]))->assertSessionHasErrors('unit_price');
        foreach ([0, -1, '1.234', 'x', '1e3x'] as $qty) {
            $this->post('/pembelian', $this->purchase(['qty' => $qty]))->assertSessionHasErrors('qty');
        }
        $this->post('/operasional', $this->expense(['category' => 'Palsu']))->assertSessionHasErrors('category');
    }

    public function test_scientific_notation_never_breaks_the_page(): void
    {
        $this->actingAs($this->manager)->post('/pembelian', $this->purchase(['qty' => '1e3']))->assertSessionHasErrors('qty');
        $this->post('/pembelian', $this->purchase(['unit_price' => '1e3']))->assertSessionHasErrors('unit_price');
    }

    public function test_technician_edits_only_own_records_and_never_deletes(): void
    {
        $kasbon = $this->kasbon();
        $own = Expense::factory()->create(['project_id' => $this->project->id, 'kasbon_id' => $kasbon->id]);
        $managers = Purchase::factory()->create(['project_id' => $this->project->id, 'created_by' => $this->manager->id]);
        $this->actingAs($this->joko);
        $this->get("/operasional/{$own->id}/edit")->assertOk();
        $this->put("/operasional/{$own->id}", $this->expense(['kasbon_id' => $kasbon->id, 'amount' => 55_000]))->assertSessionHasNoErrors();
        $this->assertSame(55_000, $own->fresh()->amount);
        $this->get("/pembelian/{$managers->id}/edit")->assertForbidden();
        $this->put("/pembelian/{$managers->id}", $this->purchase())->assertForbidden();
        $this->delete("/operasional/{$own->id}")->assertForbidden();
        $this->delete("/pembelian/{$managers->id}")->assertForbidden();

        $this->project->update(['pic_user_id' => User::factory()->create()->id]);
        $this->put("/operasional/{$own->id}", $this->expense(['kasbon_id' => $kasbon->id]))->assertNotFound();

        $this->actingAs($this->manager)->get("/pembelian/{$managers->id}/edit")->assertOk();
        $this->delete("/operasional/{$own->id}")->assertSessionHas('success');
        $this->delete("/pembelian/{$managers->id}")->assertSessionHas('success');
    }

    public function test_services_belong_to_manager_only(): void
    {
        $service = Service::factory()->create(['project_id' => $this->project->id]);
        $data = ['project_id' => $this->project->id, 'date' => '2026-12-10', 'service' => 'Desain', 'amount' => 900_000, 'status' => 'belum'];
        $this->actingAs($this->joko);
        $this->get('/jasa')->assertForbidden();
        $this->get('/jasa/baru')->assertForbidden();
        $this->post('/jasa', $data)->assertForbidden();
        $this->get("/jasa/{$service->id}/edit")->assertForbidden();
        $this->put("/jasa/{$service->id}", $data)->assertForbidden();
        $this->delete("/jasa/{$service->id}")->assertForbidden();

        $this->actingAs($this->manager);
        $this->get('/jasa/baru')->assertOk();
        $this->post('/jasa', $data)->assertSessionHasNoErrors();
        $this->put("/jasa/{$service->id}", ['status' => 'lunas'] + $data)->assertSessionHasNoErrors();
        $this->get('/jasa?status=lunas')->assertOk()->assertSee('Rp 900.000');
        $this->post('/jasa', ['project_id' => ''] + $data)->assertSessionHasErrors('project_id');
        $this->delete("/jasa/{$service->id}")->assertSessionHas('success');
    }
}
