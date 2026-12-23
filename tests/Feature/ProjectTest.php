<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Project;
use App\Models\Service;
use App\Models\User;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    private function payload(array $changes = []): array
    {
        return $changes + ['name' => 'Festival', 'po_no' => 'PO-1', 'pic_user_id' => $this->joko->id, 'value' => 5_000_000];
    }

    public function test_registration_numbers_follow_each_other(): void
    {
        $this->actingAs($this->manager)->get('/project/baru')->assertOk();
        $this->post('/project', $this->payload())->assertSessionHasNoErrors();
        $this->post('/project', $this->payload())->assertSessionHasNoErrors();
        $this->post('/project', $this->payload(['reg_no' => 'KHUSUS-1']))->assertSessionHasNoErrors();
        $this->assertSame(['REG-2026-001', 'REG-2026-002', 'KHUSUS-1'], Project::whereKeyNot($this->project->id)->orderBy('id')->pluck('reg_no')->all());

        $this->post('/project', $this->payload(['reg_no' => 'KHUSUS-1']))->assertSessionHasErrors('reg_no');
        Project::factory()->create(['reg_no' => 'REG-2026-1200']);
        $this->assertSame('REG-2026-1201', Project::nextRegNo());
    }

    public function test_person_in_charge_must_be_an_active_technician(): void
    {
        $this->actingAs($this->manager);
        $inactive = User::factory()->create(['is_active' => false]);
        foreach ([null, $this->manager->id, $inactive->id, 999_999] as $id) {
            $this->post('/project', $this->payload(['pic_user_id' => $id]))->assertSessionHasErrors('pic_user_id');
        }
    }

    public function test_technician_sees_only_own_projects_without_money(): void
    {
        $other = Project::factory()->create(['name' => 'Rahasia Orang']);
        Service::factory()->create(['project_id' => $this->project->id, 'service' => 'Jasa Tersembunyi', 'amount' => 66_666_666]);
        $this->project->update(['notes' => 'Catatan nilai kontrak']);
        $this->kasbon(['notes' => 'ada kas bon']);
        $this->actingAs($this->joko);

        foreach (['/', '/project', "/project/{$this->project->id}", '/kasbon', '/kasbon/baru', '/pembelian', '/pembelian/baru', '/operasional', '/operasional/baru'] as $url) {
            $this->get($url)->assertOk()
                ->assertDontSee('77.777.777')->assertDontSee('77777777')->assertDontSee('66.666.666')
                ->assertDontSee('Jasa Tersembunyi')->assertDontSee('Catatan nilai kontrak')->assertDontSee('Rahasia Orang')->assertDontSee('Laba');
        }
        $this->get("/project/{$other->id}")->assertNotFound();
        foreach (['/project/baru', "/project/{$this->project->id}/edit"] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/project', $this->payload())->assertForbidden();
        $this->put("/project/{$this->project->id}", $this->payload())->assertForbidden();
        $this->delete("/project/{$this->project->id}")->assertForbidden();
    }

    public function test_replacing_person_in_charge_warns_and_moves_access(): void
    {
        $budi = User::factory()->create(['name' => 'Budi']);
        $kasbon = $this->kasbon(['amount' => 500_000]);
        $url = "/project/{$this->project->id}";
        $change = $this->payload(['pic_user_id' => $budi->id]);

        $this->actingAs($this->manager)->put($url, $change)->assertSessionHasErrors('confirm_reassign');
        $this->assertStringContainsString('Rp 500.000', session('errors')->first('confirm_reassign'));
        $this->from("$url/edit")->followingRedirects()->put($url, $change)->assertOk()->assertSee('Tetap ganti penanggung jawab');
        $this->followRedirects = false;
        $this->put($url, $change + ['confirm_reassign' => '1'])->assertSessionHasNoErrors();

        $this->actingAs($this->joko)->get($url)->assertNotFound();
        $this->get("/kasbon/{$kasbon->id}")->assertNotFound();
        $this->get('/')->assertSee('Anda belum ditunjuk');

        $this->actingAs($budi)->get($url)->assertOk();
        $this->get("/kasbon/{$kasbon->id}")->assertOk()->assertSee('Joko')->assertDontSee('Catat pembelian');
        $this->get("/kasbon/{$kasbon->id}/edit")->assertForbidden();
    }

    public function test_limit_cannot_drop_below_existing_kasbon(): void
    {
        $this->kasbon(['amount' => 500_000]);
        $url = "/project/{$this->project->id}";
        $this->actingAs($this->manager);
        $this->put($url, $this->payload(['kasbon_limit' => 499_999]))->assertSessionHasErrors('kasbon_limit');
        $this->put($url, $this->payload(['kasbon_limit' => 500_000]))->assertSessionHasNoErrors();
        $this->put($url, $this->payload(['kasbon_limit' => '']))->assertSessionHasNoErrors();
        $this->assertSame(0, $this->project->fresh()->kasbon_limit);
    }

    public function test_project_with_records_cannot_be_deleted(): void
    {
        $expense = Expense::factory()->create(['project_id' => $this->project->id]);
        $this->actingAs($this->manager)->delete("/project/{$this->project->id}")->assertSessionHas('error');
        $this->assertModelExists($this->project);
        $expense->delete();
        $this->delete("/project/{$this->project->id}")->assertSessionHas('success');
        $this->assertModelMissing($this->project);
    }

    public function test_manager_pages_open(): void
    {
        $this->actingAs($this->manager);
        $this->get('/project?q=Pang&pic='.$this->joko->id)->assertOk()->assertSee('77.777.777');
        $this->get('/project?q=tidakada')->assertOk()->assertSee('Tidak ada project yang cocok');
        $this->get("/project/{$this->project->id}")->assertOk()->assertSee('Laba');
    }
}
