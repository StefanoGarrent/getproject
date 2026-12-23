<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Kasbon;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KasbonTest extends TestCase
{
    private function payload(array $changes = []): array
    {
        return $changes + ['project_id' => $this->project->id, 'date' => '2026-12-10', 'amount' => 300_000];
    }

    public function test_holder_is_always_the_person_in_charge(): void
    {
        $this->actingAs($this->joko)->post('/kasbon', $this->payload(['user_id' => $this->manager->id, 'holder_name' => 'Palsu']))->assertSessionHasNoErrors();
        $this->actingAs($this->manager)->post('/kasbon', $this->payload())->assertSessionHasNoErrors();
        $this->assertSame([[$this->joko->id, 'Joko'], [$this->joko->id, 'Joko']], Kasbon::orderBy('id')->get()->map(fn ($k) => [$k->user_id, $k->holder_name])->all());

        $this->joko->update(['name' => 'Joko Baru']);
        $this->assertSame('Joko', Kasbon::first()->holder_name);
    }

    public function test_limit_applies_to_everyone(): void
    {
        $this->project->update(['kasbon_limit' => 1_000_000]);
        $this->actingAs($this->joko)->post('/kasbon', $this->payload(['amount' => 700_000]))->assertSessionHasNoErrors();
        $this->post('/kasbon', $this->payload(['amount' => 300_001]))->assertSessionHasErrors('amount');
        $this->assertStringContainsString('Rp 300.000', session('errors')->first('amount'));
        $this->actingAs($this->manager)->post('/kasbon', $this->payload(['amount' => 300_001]))->assertSessionHasErrors('amount');
        $this->post('/kasbon', $this->payload(['amount' => 300_000]))->assertSessionHasNoErrors();

        $first = Kasbon::orderBy('id')->first();
        $this->put("/kasbon/{$first->id}", $this->payload(['amount' => 700_001]))->assertSessionHasErrors('amount');
        $this->put("/kasbon/{$first->id}", $this->payload(['amount' => 600_000]))->assertSessionHasNoErrors();
    }

    public function test_bad_amounts_are_rejected(): void
    {
        $this->actingAs($this->joko);
        foreach ([0, -5, '1.5', 'abc', '', 1_000_000_000_000, '99999999999999999999'] as $amount) {
            $this->post('/kasbon', $this->payload(['amount' => $amount]))->assertSessionHasErrors('amount');
        }
        $this->post('/kasbon', $this->payload(['date' => '2026-02-31']))->assertSessionHasErrors('date');
        $this->assertSame(0, Kasbon::count());
    }

    public function test_technician_cannot_touch_other_projects(): void
    {
        $other = Project::factory()->create();
        $foreign = Kasbon::factory()->create(['project_id' => $other->id]);
        $this->actingAs($this->joko);
        $this->post('/kasbon', $this->payload(['project_id' => $other->id]))->assertNotFound();
        $this->get("/kasbon/{$foreign->id}")->assertNotFound();
        $this->put("/kasbon/{$foreign->id}", $this->payload())->assertNotFound();
        $own = $this->kasbon();
        $this->put("/kasbon/{$own->id}", $this->payload(['project_id' => $other->id]))->assertNotFound();
        $this->assertSame($this->project->id, $own->fresh()->project_id);
    }

    public function test_technician_edits_only_what_he_created_and_never_deletes(): void
    {
        $byManager = $this->kasbon(['created_by' => $this->manager->id]);
        $own = $this->kasbon();
        $this->actingAs($this->joko);
        $this->get("/kasbon/{$byManager->id}/edit")->assertForbidden();
        $this->put("/kasbon/{$byManager->id}", $this->payload())->assertForbidden();
        $this->get("/kasbon/{$own->id}/edit")->assertOk();
        $this->put("/kasbon/{$own->id}", $this->payload(['amount' => 123_000]))->assertSessionHasNoErrors();
        $this->assertSame(123_000, $own->fresh()->amount);
        $this->delete("/kasbon/{$own->id}")->assertForbidden();
    }

    public function test_used_kasbon_is_locked(): void
    {
        $kasbon = $this->kasbon(['amount' => 300_000]);
        Expense::factory()->create(['project_id' => $this->project->id, 'kasbon_id' => $kasbon->id]);
        $second = Project::factory()->for($this->joko, 'pic')->create();
        $url = "/kasbon/{$kasbon->id}";

        $this->actingAs($this->joko);
        $this->get("$url/edit")->assertOk();
        $this->put($url, $this->payload(['amount' => 400_000]))->assertSessionHasErrors('amount');
        $this->put($url, $this->payload(['notes' => 'dikoreksi']))->assertSessionHasNoErrors();
        $this->put($url, $this->payload(['project_id' => $second->id]))->assertSessionHasErrors('project_id');

        $this->actingAs($this->manager);
        $this->put($url, $this->payload(['amount' => 400_000]))->assertSessionHasNoErrors();
        $this->put($url, $this->payload(['project_id' => $second->id, 'amount' => 400_000]))->assertSessionHasErrors('project_id');
        $this->delete($url)->assertSessionHas('error');
        $this->assertModelExists($kasbon);
    }

    public function test_unused_kasbon_moves_only_to_project_of_same_holder(): void
    {
        $kasbon = $this->kasbon();
        $budis = Project::factory()->create();
        $jokos = Project::factory()->for($this->joko, 'pic')->create();
        $this->actingAs($this->manager);
        $this->put("/kasbon/{$kasbon->id}", $this->payload(['project_id' => $budis->id]))->assertSessionHasErrors('project_id');
        $this->put("/kasbon/{$kasbon->id}", $this->payload(['project_id' => $jokos->id]))->assertSessionHasNoErrors();
        $this->delete("/kasbon/{$kasbon->id}")->assertSessionHas('success');
    }

    public function test_photo_is_private_checked_and_kept(): void
    {
        Storage::fake('local');
        $this->actingAs($this->joko);
        $script = tempnam(sys_get_temp_dir(), 'nota');
        file_put_contents($script, '<?php echo 1;');
        $this->post('/kasbon', $this->payload(['photo' => new UploadedFile($script, 'nota.jpg', 'image/jpeg', null, true)]))->assertSessionHasErrors('photo');
        unlink($script);
        $this->post('/kasbon', $this->payload(['photo' => UploadedFile::fake()->image('nota.jpg')->size(5121)]))->assertSessionHasErrors('photo');
        $this->post('/kasbon', $this->payload(['photo' => UploadedFile::fake()->image('nota.jpg')]))->assertSessionHasNoErrors();
        $kasbon = Kasbon::sole();
        $old = $kasbon->photo_path;
        $this->get("/foto/kasbon/{$kasbon->id}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->put("/kasbon/{$kasbon->id}", $this->payload(['notes' => 'tanpa foto baru']))->assertSessionHasNoErrors();
        $this->assertSame($old, $kasbon->fresh()->photo_path);

        $this->project->update(['kasbon_limit' => 300_000]);
        $this->post('/kasbon', $this->payload(['photo' => UploadedFile::fake()->image('b.png')]))->assertSessionHasErrors('amount');
        $this->assertSame([$old], Storage::disk('local')->allFiles());

        $this->put("/kasbon/{$kasbon->id}", $this->payload(['photo' => UploadedFile::fake()->image('c.png')]))->assertSessionHasNoErrors();
        $this->assertSame([$kasbon->fresh()->photo_path], Storage::disk('local')->allFiles());

        $this->actingAs(User::factory()->create())->get("/foto/kasbon/{$kasbon->id}")->assertNotFound();
        $this->post('/logout');
        $this->get("/foto/kasbon/{$kasbon->id}")->assertRedirect('/login');
    }

    public function test_list_filters_and_ignores_nonsense(): void
    {
        $this->kasbon(['date' => '2026-01-05', 'notes' => 'sewa tenda']);
        $this->kasbon(['date' => '2026-02-05', 'notes' => 'beli lampu 100%']);
        $this->actingAs($this->manager);
        $this->get('/kasbon?from=2026-02-01&to=2026-02-28')->assertSee('05/02/2026')->assertDontSee('05/01/2026');
        $this->get('/kasbon?q=100%25')->assertSee('05/02/2026')->assertDontSee('05/01/2026');
        $this->get('/kasbon?project_id='.$this->project->id)->assertSee('05/01/2026');
        foreach (['q[]=a', 'from=2026-02-31', 'from=x&to[]=y', 'project_id=abc', 'project_id[]=1', 'page=abc', 'project_id=99999999999999999999999'] as $query) {
            $this->get("/kasbon?$query")->assertOk();
        }
        foreach (['/pembelian', '/operasional', '/jasa', '/project'] as $url) {
            $this->get("$url?q[]=a&from=x&category[]=1&status=zz&pic=q")->assertOk();
        }
        $this->get('/kasbon/baru?project_id=abc')->assertOk();
    }
}
