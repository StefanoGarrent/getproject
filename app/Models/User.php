<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    public const MANAGER = 'manager';

    public const TEKNISI = 'teknisi';

    public const ROLES = [self::MANAGER => 'Manager', self::TEKNISI => 'Teknisi'];

    protected $fillable = ['name', 'username', 'role', 'is_active', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_active' => 'boolean'];
    }

    public function isManager(): bool
    {
        return $this->role === self::MANAGER;
    }

    /** Project yang sedang menjadi tanggung jawabnya. */
    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'pic_user_id');
    }

    /** Pernah memegang kas bon atau membuat catatan apa pun. */
    public function hasRecords(): bool
    {
        if ($this->projects()->exists() || Kasbon::where('user_id', $this->id)->exists()) {
            return true;
        }

        foreach ([Project::class, Kasbon::class, Purchase::class, Expense::class, Service::class, KasbonReturn::class] as $model) {
            if ($model::where('created_by', $this->id)->exists()) {
                return true;
            }
        }

        return false;
    }

    /** Keluarkan akun ini dari semua perangkat, kecuali sesi yang disebut. */
    public function endSessions(?string $exceptId = null): void
    {
        DB::table('sessions')
            ->where('user_id', $this->id)
            ->when($exceptId, fn ($query) => $query->where('id', '!=', $exceptId))
            ->delete();
    }
}
