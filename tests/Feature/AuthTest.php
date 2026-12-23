<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AccountSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    private function attempt(string $password, string $username = 'joko')
    {
        return $this->post('/login', compact('username', 'password'));
    }

    private function openSession(string $id, User $user): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'payload' => '', 'last_activity' => time()]);
    }

    public function test_guest_is_sent_to_login_and_can_enter(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->attempt('password')->assertRedirect('/');
        $this->assertAuthenticatedAs($this->joko);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_sixth_attempt_is_locked_for_five_minutes(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->attempt('salah')->assertSessionHasErrors(['username' => 'Username atau password salah.']);
        }
        $this->attempt('password')->assertSessionHasErrors('username');
        $this->assertGuest();

        $this->travel(301)->seconds();
        $this->attempt('password')->assertRedirect('/');
    }

    public function test_inactive_account_cannot_enter_and_is_logged_out_mid_session(): void
    {
        $this->actingAs($this->joko)->get('/')->assertOk();
        $this->joko->update(['is_active' => false]);
        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
        $this->attempt('password')->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_profile_changes_name_and_password(): void
    {
        $this->openSession('lain', $this->joko);
        $this->openSession('manager', $this->manager);
        $this->actingAs($this->joko)->get('/profil')->assertOk();
        $this->put('/profil', ['name' => 'Joko Susilo', 'role' => 'manager'])->assertSessionHasNoErrors();
        $this->assertSame(['Joko Susilo', 'teknisi'], [$this->joko->fresh()->name, $this->joko->fresh()->role]);

        $new = ['password' => 'rahasia-baru', 'password_confirmation' => 'rahasia-baru'];
        $this->put('/profil/password', $new + ['current_password' => 'salah'])->assertSessionHasErrors('current_password');
        $this->put('/profil/password', ['current_password' => 'password', 'password' => 'pendek7', 'password_confirmation' => 'pendek7'])->assertSessionHasErrors('password');
        $this->assertDatabaseHas('sessions', ['id' => 'lain']);

        $this->put('/profil/password', $new + ['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('rahasia-baru', $this->joko->fresh()->password));
        $this->assertDatabaseMissing('sessions', ['id' => 'lain']);
        $this->assertDatabaseHas('sessions', ['id' => 'manager']);
    }

    public function test_seeder_creates_first_accounts_only_once(): void
    {
        $this->project->delete();
        User::query()->delete();
        config(['getproject.manager_password' => 'awal-manager']);

        $this->seed(AccountSeeder::class);
        $this->assertSame(['joko' => 'teknisi', 'manager' => 'manager'], User::orderBy('username')->pluck('role', 'username')->all());
        $this->assertTrue(Hash::check('awal-manager', User::where('username', 'manager')->value('password')));

        User::where('username', 'joko')->update(['username' => 'budi']);
        $this->seed(AccountSeeder::class);
        $this->assertSame(2, User::count());
    }
}
