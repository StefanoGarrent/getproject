<?php

namespace App\Services;

use App\Models\Kasbon;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;

/** Satu-satunya tempat menghitung rekap. */
class Recap
{
    /** @return array{totals: array<string, int|float>, projects: Collection, holders: Collection} */
    public function manager(): array
    {
        $projects = Project::with('pic:id,name')
            ->withSum('purchases', 'total')->withSum('expenses', 'amount')->withSum('services', 'amount')
            ->withSum(['services as unpaid' => fn ($q) => $q->where('status', 'belum')], 'amount')
            ->orderByDesc('id')->get()
            ->map(function (Project $p) {
                $purchases = (int) $p->purchases_sum_total;
                $expenses = (int) $p->expenses_sum_amount;
                $services = (int) $p->services_sum_amount;
                $out = $purchases + $expenses + $services;

                return [
                    'id' => $p->id, 'reg_no' => $p->reg_no, 'name' => $p->name, 'pic' => $p->pic->name,
                    'value' => $p->value, 'purchases' => $purchases, 'expenses' => $expenses, 'services' => $services,
                    'unpaid' => (int) $p->unpaid, 'out' => $out, 'profit' => $p->value - $out,
                    'margin' => $this->margin($p->value, $out),
                ];
            })->toBase();

        $kasbons = Kasbon::withSpent()->with('holder:id,name')->get();

        $totals = collect(['value', 'purchases', 'expenses', 'services', 'unpaid', 'out', 'profit'])
            ->mapWithKeys(fn (string $key) => [$key => $projects->sum($key)])->all();
        $totals['margin'] = $this->margin($totals['value'], $totals['out']);

        return [
            'totals' => [...$totals, ...$this->kasbonTotals($kasbons)],
            'projects' => $projects,
            'holders' => $kasbons->groupBy('user_id')
                ->map(fn (Collection $own) => ['name' => $own->first()->holder->name, ...$this->kasbonTotals($own)])
                ->sortBy('name')->values()->toBase(),
        ];
    }

    /** Hanya kas bon miliknya pada project yang ia pegang. Tidak memuat nilai project, jasa, atau laba. */
    public function technician(User $user): array
    {
        $projects = Project::select(['id', 'reg_no', 'name', 'client', 'kasbon_limit'])
            ->where('pic_user_id', $user->id)->withSum('kasbons', 'amount')->orderByDesc('id')->get();
        $kasbons = Kasbon::withSpent()->where('user_id', $user->id)->whereIn('project_id', $projects->modelKeys())->get();

        return [
            'totals' => $this->kasbonTotals($kasbons),
            'projects' => $projects->map(fn (Project $p) => [
                'id' => $p->id, 'reg_no' => $p->reg_no, 'name' => $p->name, 'client' => $p->client,
                'limit_left' => $p->kasbon_limit === 0 ? null : max(0, $p->kasbon_limit - (int) $p->kasbons_sum_amount),
                ...$this->kasbonTotals($kasbons->where('project_id', $p->id)),
            ])->toBase(),
        ];
    }

    /** Sisa dan kelebihan dijumlahkan per kas bon, sehingga tidak saling menutupi. */
    private function kasbonTotals(Collection $kasbons): array
    {
        return [
            'requested' => $kasbons->sum('amount'),
            'spent' => $kasbons->sum(fn (Kasbon $k) => $k->spent),
            'remaining' => $kasbons->sum(fn (Kasbon $k) => $k->remaining),
            'over' => $kasbons->sum(fn (Kasbon $k) => $k->over),
        ];
    }

    private function margin(int $value, int $out): ?float
    {
        return $value > 0 ? round(($value - $out) / $value * 100, 1) : null;
    }
}
