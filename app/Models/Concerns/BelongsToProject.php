<?php

namespace App\Models\Concerns;

use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Catatan milik sebuah project: siapa yang boleh melihat dan mengeditnya. */
trait BelongsToProject
{
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isManager()) {
            $query->whereHas('project', fn (Builder $project) => $project->where('pic_user_id', $user->id));
        }
    }

    public function editableBy(User $user): bool
    {
        return $user->isManager()
            || ($this->created_by === $user->id && $this->project->pic_user_id === $user->id);
    }
}
