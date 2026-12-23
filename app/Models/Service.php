<?php

namespace App\Models;

use App\Models\Concerns\BelongsToProject;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    use BelongsToProject, HasFactory;

    public const STATUSES = ['belum' => 'Belum Bayar', 'lunas' => 'Lunas'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date' => 'date', 'amount' => 'integer', 'project_id' => 'integer', 'created_by' => 'integer'];
    }
}
