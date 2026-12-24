<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Project extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'letter_date' => 'date', 'start_date' => 'date',
            'value' => 'integer', 'kasbon_limit' => 'integer', 'pic_user_id' => 'integer',
        ];
    }

    public function pic(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pic_user_id');
    }

    public function kasbons(): HasMany
    {
        return $this->hasMany(Kasbon::class);
    }

    public function kasbonReturns(): HasManyThrough
    {
        return $this->hasManyThrough(KasbonReturn::class, Kasbon::class);
    }

    /** Kas bon yang dihitung ke batas project. Uang yang sudah dikembalikan membuat batasnya lega lagi. */
    public function kasbonHeld(?Kasbon $except = null): int
    {
        return (int) $this->kasbons()->when($except, fn ($q) => $q->whereKeyNot($except->id))->sum('amount')
            - (int) $this->kasbonReturns()->when($except, fn ($q) => $q->where('kasbon_returns.kasbon_id', '!=', $except->id))->sum('kasbon_returns.amount');
    }

    /** Sisa batas kas bon, atau null jika tanpa batas. */
    public function kasbonLimitLeft(): ?int
    {
        return $this->kasbon_limit === 0 ? null : max(0, $this->kasbon_limit - $this->kasbonHeld());
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isManager()) {
            $query->where('pic_user_id', $user->id);
        }
    }

    public function hasRecords(): bool
    {
        return $this->kasbons()->exists() || $this->purchases()->exists()
            || $this->expenses()->exists() || $this->services()->exists();
    }

    public function label(): string
    {
        return "{$this->reg_no} - {$this->name}";
    }

    /** Nomor berikutnya untuk tahun ini, mis. REG-2026-004. */
    public static function nextRegNo(): string
    {
        $prefix = 'REG-'.now()->year.'-';

        $last = static::where('reg_no', 'like', $prefix.'%')->pluck('reg_no')
            ->map(fn (string $no) => substr($no, strlen($prefix)))
            ->filter(fn (string $no) => ctype_digit($no) && strlen($no) <= 9)
            ->max(fn (string $no) => (int) $no) ?? 0;

        return $prefix.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }
}
