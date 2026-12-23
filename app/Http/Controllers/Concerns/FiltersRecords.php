<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Project;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

trait FiltersRecords
{
    /** Terapkan pencarian, project, dan rentang tanggal. Nilai yang tidak masuk akal diabaikan. */
    protected function applyFilters(Builder $query, Request $request, array $searchable): Builder
    {
        $search = $this->text($request, 'q');
        $project = $this->text($request, 'project_id');

        return $query
            ->when($search !== '', fn (Builder $q) => $q->where(function (Builder $q) use ($search, $searchable) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                foreach ($searchable as $column) {
                    $q->orWhere($column, 'like', $like);
                }
                $q->orWhereHas('project', fn (Builder $p) => $p->where('name', 'like', $like)->orWhere('reg_no', 'like', $like));
            }))
            ->when(ctype_digit($project), fn (Builder $q) => $q->where('project_id', $project))
            ->when($this->date($request, 'from'), fn (Builder $q, string $date) => $q->where('date', '>=', $date))
            ->when($this->date($request, 'to'), fn (Builder $q, string $date) => $q->where('date', '<=', $date));
    }

    protected function text(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? mb_substr(trim($value), 0, 100) : '';
    }

    private function date(Request $request, string $key): ?string
    {
        $value = $this->text($request, $key);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && CarbonImmutable::canBeCreatedFromFormat($value, 'Y-m-d')
            ? $value : null;
    }

    /** Pilihan project untuk formulir dan filter, tanpa nilai project. */
    protected function projectOptions(User $user): Collection
    {
        return Project::visibleTo($user)->orderByDesc('id')->get(['id', 'reg_no', 'name', 'pic_user_id', 'kasbon_limit']);
    }
}
