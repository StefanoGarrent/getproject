<?php

namespace App\Http\Controllers;

use App\Models\Kasbon;
use App\Models\Project;
use App\Services\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class KasbonController extends Controller
{
    use Concerns\FiltersRecords, Concerns\SavesRecords;

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = $this->filtered($request);

        return view('kasbons.index', [
            'total' => (int) (clone $query)->sum('amount'),
            'kasbons' => $query->withSpent()->with('project:id,reg_no,name,pic_user_id')
                ->latest('date')->latest('id')->paginate(25)->withQueryString(),
            'projects' => $this->projectOptions($user),
        ]);
    }

    public function show(Request $request, int $id): View
    {
        $kasbon = Kasbon::visibleTo($request->user())->withSpent()
            ->with('project:id,reg_no,name,po_no,pic_user_id', 'purchases', 'expenses', 'returns.creator:id,name')->findOrFail($id);

        return view('kasbons.show', ['kasbon' => $kasbon]);
    }

    public function export(Request $request, Csv $csv): StreamedResponse
    {
        $rows = $this->filtered($request)->withSpent()->with('project:id,reg_no,name')->latest('date')->latest('id')->lazy();

        return $csv->download('kas-bon', ['Tanggal', 'Nomor registrasi', 'Project', 'Pemegang', 'Diminta', 'Dipakai', 'Dikembalikan', 'Sisa', 'Kelebihan', 'Catatan'],
            $rows->map(fn (Kasbon $k) => [
                $k->date->format('Y-m-d'), $k->project->reg_no, $k->project->name, $k->holder_name,
                $k->amount, $k->spent, $k->returned, $k->remaining, $k->over, $k->notes,
            ]));
    }

    private function filtered(Request $request): Builder
    {
        return $this->applyFilters(Kasbon::visibleTo($request->user()), $request, ['holder_name', 'notes']);
    }

    public function create(Request $request): View
    {
        $kasbon = new Kasbon(['date' => today(), 'project_id' => $request->integer('project_id') ?: null]);

        return $this->form($request, $kasbon);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function edit(Request $request, int $id): View
    {
        return $this->form($request, $this->editable($request, $id));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        return $this->save($request, $this->editable($request, $id));
    }

    public function destroy(int $id): RedirectResponse
    {
        $kasbon = Kasbon::findOrFail($id);

        $deleted = DB::transaction(function () use ($kasbon) {
            Project::lockForUpdate()->findOrFail($kasbon->project_id);

            return $kasbon->isUsed() ? false : $kasbon->delete();
        });

        if (! $deleted) {
            return back()->with('error', 'Kas bon ini sudah dipakai atau dikembalikan, jadi tidak bisa dihapus.');
        }

        if ($kasbon->photo_path) {
            Storage::disk('local')->delete($kasbon->photo_path);
        }

        return redirect()->route('kasbons.index')->with('success', 'Kas bon dihapus.');
    }

    private function form(Request $request, Kasbon $kasbon): View
    {
        return view('kasbons.form', [
            'kasbon' => $kasbon,
            'used' => $kasbon->exists && $kasbon->isUsed(),
            'projects' => $this->projectOptions($request->user())->load('pic:id,name'),
        ]);
    }

    private function editable(Request $request, int $id): Kasbon
    {
        $kasbon = Kasbon::visibleTo($request->user())->findOrFail($id);
        abort_unless($kasbon->editableBy($request->user()), 403, 'Anda hanya bisa mengedit kas bon yang Anda buat.');

        return $kasbon;
    }

    private function save(Request $request, ?Kasbon $kasbon): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'project_id' => 'required|integer',
            'amount' => $this->moneyRule(1),
            'notes' => 'nullable|string|max:2000',
            'photo' => $this->photoRule(),
        ]);
        unset($data['photo']);
        $data['amount'] = (int) $data['amount'];

        $saved = $this->withPhoto($request, $kasbon?->photo_path, fn (?string $photo) => $this->withProject(
            $user, (int) $data['project_id'], $kasbon?->project_id,
            function (Project $project) use ($user, $data, $kasbon, $photo) {
                if ($kasbon) {
                    $this->guardChanges($kasbon->refresh(), $project, $data['amount'], $user->isManager());
                }
                $this->guardLimit($project, $data['amount'], $kasbon);

                if ($photo) {
                    $data['photo_path'] = $photo;
                }

                if ($kasbon) {
                    $kasbon->update($data);

                    return $kasbon;
                }

                return Kasbon::create($data + [
                    'user_id' => $project->pic_user_id,
                    'holder_name' => $project->pic->name,
                    'created_by' => $user->id,
                ]);
            }
        ));

        return redirect()->route('kasbons.show', $saved->id)->with('success', $kasbon ? 'Kas bon diperbarui.' : 'Kas bon tercatat.');
    }

    private function guardChanges(Kasbon $kasbon, Project $project, int $amount, bool $isManager): void
    {
        $moves = $kasbon->project_id !== $project->id;

        if ($kasbon->isUsed()) {
            if ($moves) {
                throw ValidationException::withMessages(['project_id' => 'Kas bon yang sudah dipakai tidak bisa dipindah ke project lain.']);
            }
            if (! $isManager && $amount !== $kasbon->amount) {
                throw ValidationException::withMessages(['amount' => 'Kas bon sudah dipakai. Jumlahnya hanya bisa dikoreksi manager.']);
            }
        }

        if ($amount < $kasbon->returned) {
            throw ValidationException::withMessages(['amount' => 'Jumlah tidak boleh di bawah yang sudah dikembalikan, '.rupiah($kasbon->returned).'.']);
        }

        if ($moves && $project->pic_user_id !== $kasbon->user_id) {
            throw ValidationException::withMessages(['project_id' => "Penanggung jawab project itu bukan {$kasbon->holder_name}."]);
        }
    }

    private function guardLimit(Project $project, int $amount, ?Kasbon $kasbon): void
    {
        // Koreksi lain pada kas bon lama tetap bisa disimpan selama jumlahnya tidak naik.
        $grows = ! $kasbon || $kasbon->project_id !== $project->id || $amount > $kasbon->amount;

        if ($project->kasbon_limit === 0 || ! $grows) {
            return;
        }

        $others = $project->kasbonHeld($kasbon) - ($kasbon->returned ?? 0);
        if ($others + $amount > $project->kasbon_limit) {
            throw ValidationException::withMessages([
                'amount' => 'Melebihi batas kas bon project. Sisa batas: '.rupiah(max(0, $project->kasbon_limit - $others)).'.',
            ]);
        }
    }
}
