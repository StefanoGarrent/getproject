<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Sisa kas bon yang dikembalikan ke kantor. */
class KasbonReturn extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'integer', 'kasbon_id' => 'integer', 'created_by' => 'integer'];
    }

    public function kasbon(): BelongsTo
    {
        return $this->belongsTo(Kasbon::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
