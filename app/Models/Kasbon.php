<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kasbon extends Model
{
    use BelongsToProject, HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'amount' => 'integer',
            'project_id' => 'integer', 'user_id' => 'integer', 'created_by' => 'integer',
        ];
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(KasbonReturn::class);
    }

    /** Sudah dipakai belanja, atau sisanya sudah pernah dikembalikan. */
    public function isUsed(): bool
    {
        return $this->purchases()->exists() || $this->expenses()->exists() || $this->returns()->exists();
    }

    /** Muat jumlah terpakai dan dikembalikan sekaligus, supaya daftar panjang tetap satu query. */
    public function scopeWithSpent(Builder $query): void
    {
        $query->withSum('purchases', 'total')->withSum('expenses', 'amount')->withSum('returns', 'amount');
    }

    protected function spent(): Attribute
    {
        return Attribute::get(function () {
            if (! array_key_exists('purchases_sum_total', $this->attributes)) {
                $this->loadSum('purchases', 'total')->loadSum('expenses', 'amount');
            }

            return (int) $this->attributes['purchases_sum_total'] + (int) $this->attributes['expenses_sum_amount'];
        })->withoutObjectCaching();
    }

    /** Sisa yang sudah dikembalikan ke kantor. */
    protected function returned(): Attribute
    {
        return Attribute::get(function () {
            if (! array_key_exists('returns_sum_amount', $this->attributes)) {
                $this->loadSum('returns', 'amount');
            }

            return (int) $this->attributes['returns_sum_amount'];
        })->withoutObjectCaching();
    }

    /** Uang muka yang masih dipegang. */
    protected function remaining(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->amount - $this->returned - $this->spent));
    }

    /** Pengeluaran yang melebihi uang muka setelah dikurangi yang dikembalikan. */
    protected function over(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->spent + $this->returned - $this->amount));
    }
}
