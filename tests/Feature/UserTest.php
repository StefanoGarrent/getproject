<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserTest extends TestCase
{
    private function payload(User $user, array $changes = []): array
    {
        return $changes + ['name' => $user->name, 'username' => $user->username, 'role' => $user->role, 'is_active' => '1', 'password' => ''];
    }

    public function test_technician_has_no_access(): void
    {
        $this->actingAs($this->joko);
        $this->get('/pengguna')->assertForbidden();
        $this->post('/pengguna', [])->assertForbidden();
        $this->put("/pengguna/{$this->joko->id}", $this->payload($this->joko, ['role' => 'manager']))->assertForbidden();
        $this->delete("/pengguna/{$this->manager->id}")->assertForbidden();
    }

    public function test_manager_adds_and_edits_accounts(): void
    {
        $this->actingAs($this->manager)->get('/pengguna')->assertOk()->assertSee('Joko');
        $this->get('/pengguna/baru')->assertOk();
        $this->get("/pengguna/{$this->joko->id}/edit")->assertOk();
        $new = ['name' => 'Budi', 'username' => 'budi', 'role' => 'teknisi', 'password' => 'rahasia123'];
        $this->post('/pengguna', $new)->assertSessionHasNoErrors();
        $this->post('/pengguna', $new)->assertSessionHasErrors('username');
        $this->post('/pengguna', ['username' => 'x y', 'role' => 'admin'] + $new)->assertSessionHasErrors(['username', 'role']);

        $budi = User::where('username', 'budi')->first();
        $this->assertTrue($budi->is_active);
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $budi->id, 'payload' => '', 'last_activity' => time()]);
        $this->put("/pengguna/{$budi->id}", $this->payload($budi, ['name' => 'Budi S']))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('sessions', ['id' => 's1']);
        $this->put("/pengguna/{$budi->id}", $this->payload($budi, ['password' => 'diganti-manager']))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => 's1']);
    }

    public function test_manager_cannot_lock_himself_out(): void
    {
        $url = "/pengguna/{$this->manager->id}";
        $this->actingAs($this->manager);
        $this->put($url, $this->payload($this->manager, ['role' => 'teknisi']))->assertSessionHasErrors('role');
        $this->put($url, $this->payload($this->manager, ['is_active' => '0']))->assertSessionHasErrors('role');
        $this->delete($url)->assertSessionHas('error');
        $this->assertTrue($this->manager->fresh()->isManager() && $this->manager->fresh()->is_active);
    }

    public function test_person_in_charge_cannot_be_demoted_or_deactivated(): void
    {
        $url = "/pengguna/{$this->joko->id}";
        $this->actingAs($this->manager);
        $this->put($url, $this->payload($this->joko, ['role' => 'manager']))->assertSessionHasErrors('role');
        $this->put($url, $this->payload($this->joko, ['is_active' => '0']))->assertSessionHasErrors('role');
        $this->delete($url)->assertSessionHas('error');

        $kasbon = $this->kasbon();
        $this->project->update(['pic_user_id' => User::factory()->create()->id]);
        $this->delete($url)->assertSessionHas('error');
        $this->put($url, $this->payload($this->joko, ['is_active' => '0']))->assertSessionHasNoErrors();
        $this->assertFalse($this->joko->fresh()->is_active);
        $this->assertSame('Joko', $kasbon->fresh()->holder_name);
    }

    public function test_unused_account_can_be_deleted(): void
    {
        $budi = User::factory()->create();
        $this->actingAs($this->manager)->delete("/pengguna/{$budi->id}")->assertSessionHas('success');
        $this->assertModelMissing($budi);
    }
}
