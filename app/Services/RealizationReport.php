<?php

namespace App\Services;

use App\Models\Kasbon;
use App\Models\Project;
use Illuminate\Support\Collection;

/** Rincian kas bon dan pengeluaran per project. */
class RealizationReport
{
    /** @return Collection<int, array{project: Project, totals: array<string, int|float|null>}> */
    public function build(?int $projectId = null): Collection
    {
        $newest = fn ($q) => $q->orderBy('date')->orderBy('id');

        return Project::with([
            'pic:id,name',
            'kasbons' => fn ($q) => $newest($q)->withSpent(),
            'purchases' => fn ($q) => $newest($q)->with('kasbon:id,holder_name'),
            'expenses' => fn ($q) => $newest($q)->with('kasbon:id,holder_name'),
            'services' => $newest,
        ])->when($projectId, fn ($q) => $q->whereKey($projectId))->orderByDesc('id')->get()
            ->map(fn (Project $project) => ['project' => $project, 'totals' => $this->totals($project)])->toBase();
    }

    /** Jumlahkan total beberapa project. */
    public function sum(Collection $groups): array
    {
        $totals = [];
        foreach ($this->totals(new Project(['value' => 0])) as $key => $zero) {
            $totals[$key] = $groups->sum(fn (array $g) => $g['totals'][$key] ?? 0);
        }

        return ['margin' => $this->margin($totals)] + $totals;
    }

    private function totals(Project $p): array
    {
        $totals = [
            'value' => $p->value,
            'purchases' => $p->purchases->sum('total'),
            'purchases_kasbon' => $p->purchases->whereNotNull('kasbon_id')->sum('total'),
            'expenses' => $p->expenses->sum('amount'),
            'expenses_kasbon' => $p->expenses->whereNotNull('kasbon_id')->sum('amount'),
            'services' => $p->services->sum('amount'),
            'requested' => $p->kasbons->sum('amount'),
            'spent' => $p->kasbons->sum(fn (Kasbon $k) => $k->spent),
            'returned' => $p->kasbons->sum(fn (Kasbon $k) => $k->returned),
            'remaining' => $p->kasbons->sum(fn (Kasbon $k) => $k->remaining),
            'over' => $p->kasbons->sum(fn (Kasbon $k) => $k->over),
        ];
        $totals['out'] = $totals['purchases'] + $totals['expenses'] + $totals['services'];
        $totals['profit'] = $totals['value'] - $totals['out'];
        $totals['margin'] = $this->margin($totals);

        return $totals;
    }

    private function margin(array $totals): ?float
    {
        return $totals['value'] > 0 ? round($totals['profit'] / $totals['value'] * 100, 1) : null;
    }
}
