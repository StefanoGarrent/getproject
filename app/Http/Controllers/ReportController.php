<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Service;
use App\Models\Setting;
use App\Services\Csv;
use App\Services\RealizationReport;
use Generator;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use Concerns\FiltersRecords;

    public function __construct(private RealizationReport $report) {}

    public function index(Request $request): View
    {
        $groups = $this->groups($request);

        return view('reports.index', [
            'groups' => $groups,
            'totals' => $this->report->sum($groups),
            'projects' => $this->projectOptions($request->user()),
            'selected' => $this->projectId($request),
        ]);
    }

    public function print(Request $request): View
    {
        $groups = $this->groups($request);

        return view('print.report', ['groups' => $groups, 'totals' => $this->report->sum($groups), 'company' => Setting::company()]);
    }

    public function csv(Request $request, Csv $csv): StreamedResponse
    {
        $groups = $this->groups($request);
        $name = $this->projectId($request) ? 'laporan-'.preg_replace('/[^A-Za-z0-9._-]+/', '-', $groups->first()['project']->reg_no) : 'laporan-semua';

        return $csv->download($name, ['RINCIAN PER PROJECT'], $this->rows($groups));
    }

    /** @return Collection<int, array> */
    private function groups(Request $request): Collection
    {
        $id = $this->projectId($request);
        if ($id) {
            Project::findOrFail($id);
        }

        return $this->report->build($id);
    }

    private function projectId(Request $request): ?int
    {
        $id = $this->text($request, 'project_id');

        return ctype_digit($id) && strlen($id) <= 18 ? ((int) $id ?: null) : null;
    }

    private function rows(Collection $groups): Generator
    {
        yield ['Nomor registrasi', 'Project', 'Klien', 'Jenis', 'Tanggal', 'Uraian', 'Keterangan', 'Dari kas bon', 'Jumlah'];

        foreach ($groups as ['project' => $p]) {
            $base = [$p->reg_no, $p->name, $p->client];
            foreach ($p->kasbons as $k) {
                yield [...$base, 'Kas bon', $k->date->format('Y-m-d'), "Kas bon {$k->holder_name}",
                    'Dipakai '.rupiah($k->spent).', dikembalikan '.rupiah($k->returned).', sisa '.rupiah($k->remaining).', kelebihan '.rupiah($k->over), $k->holder_name, $k->amount];
            }
            foreach ($p->purchases as $r) {
                yield [...$base, 'Pembelian', $r->date->format('Y-m-d'), $r->item.' ('.jumlah($r->qty).' x '.rupiah($r->unit_price).')', $r->supplier, $r->kasbon?->holder_name, $r->total];
            }
            foreach ($p->expenses as $r) {
                yield [...$base, 'Operasional', $r->date->format('Y-m-d'), $r->description, $r->category, $r->kasbon?->holder_name, $r->amount];
            }
            foreach ($p->services as $r) {
                yield [...$base, 'Jasa', $r->date->format('Y-m-d'), $r->service, trim($r->vendor.' '.Service::STATUSES[$r->status]), null, $r->amount];
            }
        }

        yield [];
        yield ['RINGKASAN PER PROJECT'];
        yield ['Nomor registrasi', 'Project', 'Klien', 'Penanggung jawab', 'Nilai project', 'Total keluar', 'Laba', 'Margin %',
            'Pembelian', 'Pembelian dari kas bon', 'Operasional', 'Operasional dari kas bon', 'Jasa', 'Kas bon diminta', 'Kas bon dipakai', 'Kas bon dikembalikan', 'Sisa kas bon', 'Kelebihan kas bon'];

        foreach ($groups as ['project' => $p, 'totals' => $t]) {
            yield [$p->reg_no, $p->name, $p->client, $p->pic->name, $t['value'], $t['out'], $t['profit'], $t['margin'],
                $t['purchases'], $t['purchases_kasbon'], $t['expenses'], $t['expenses_kasbon'], $t['services'], $t['requested'], $t['spent'], $t['returned'], $t['remaining'], $t['over']];
        }
    }
}
