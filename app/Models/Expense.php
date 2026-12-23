<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use BelongsToProject, HasFactory;

    public const CATEGORIES = ['Operasional', 'Transport', 'Sewa', 'Utilitas', 'Lainnya'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'date' => 'date', 'amount' => 'integer',
            'project_id' => 'integer', 'kasbon_id' => 'integer', 'created_by' => 'integer',
        ];
    }

    public function kasbon(): BelongsTo
    {
        return $this->belongsTo(Kasbon::class);
    }
}
