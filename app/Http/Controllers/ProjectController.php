<?php

namespace App\Http\Controllers;

use App\Models\Kasbon;
use App\Models\Project;
use App\Models\User;
use App\Services\Csv;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProjectController extends Controller
{
    use Concerns\FiltersRecords, Concerns\SavesRecords;

    /** Kolom yang boleh diterima halaman teknisi. Nilai dan catatan sengaja tidak ada. */
    private const TECHNICIAN_COLUMNS = ['id', 'reg_no', 'po_no', 'name', 'client', 'pic_user_id', 'kasbon_limit', 'start_date'];

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('projects.index', [
            'projects' => $this->filtered($request)->paginate(25)->withQueryString(),
            'technicians' => $user->isManager() ? $this->technicians() : collect(),
        ]);
    }

    public function export(Request $request, Csv $csv): StreamedResponse
    {
        return $csv->download('project', [
            'Nomor registrasi', 'Nomor PO / penawaran', 'Tanggal penawaran', 'Nama project', 'Klien', 'Penanggung jawab',
            'Nilai project', 'Batas kas bon', 'Tanggal mulai', 'Catatan',
        ], $this->filtered($request)->lazy()->map(fn (Project $p) => [
            $p->reg_no, $p->po_no, $p->letter_date?->format('Y-m-d'), $p->name, $p->client, $p->pic->name,
            $p->value, $p->kasbon_limit, $p->start_date?->format('Y-m-d'), $p->notes,
        ]));
    }

    private function filtered(Request $request): Builder
    {
        $user = $request->user();
        $search = $this->text($request, 'q');
        $pic = $this->text($request, 'pic');

        return $this->visible($user)
            ->with('pic:id,name')
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('reg_no', 'like', $like)
                    ->orWhere('po_no', 'like', $like)->orWhere('client', 'like', $like));
            })
            ->when($user->isManager() && ctype_digit($pic), fn (Builder $q) => $q->where('pic_user_id', $pic))
            ->orderByDesc('id');
    }

    public function show(Request $request, int $id): View
    {
        $user = $request->user();
        $project = $this->visible($user)->with('pic:id,name')->findOrFail($id);

        return view('projects.show', [
            'project' => $project,
            'kasbons' => $project->kasbons()->withSpent()->orderByDesc('date')->orderByDesc('id')->get(),
            'purchases' => $project->purchases()->with('kasbon:id,holder_name')->orderByDesc('date')->orderByDesc('id')->get(),
            'expenses' => $project->expenses()->with('kasbon:id,holder_name')->orderByDesc('date')->orderByDesc('id')->get(),
            'services' => $user->isManager() ? $project->services()->orderByDesc('date')->orderByDesc('id')->get() : null,
        ]);
    }

    public function create(): View
    {
        return view('projects.form', ['project' => new Project, 'technicians' => $this->technicians()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request) + ['created_by' => $request->user()->id];

        $project = $this->withUpload($request, 'offer', 'penawaran', null,
            fn (?string $path) => $this->createWithRegNo($data + $this->offer($request, $path)));

        return redirect()->route('projects.show', $project->id)
            ->with('success', "Project {$project->reg_no} terdaftar. Penanggung jawab: {$project->pic->name}.");
    }

    private function createWithRegNo(array $data): Project
    {
        $automatic = blank($data['reg_no']);

        // Dua project yang didaftarkan bersamaan bisa mendapat nomor yang sama; ambil nomor berikutnya.
        for ($attempt = 1; ; $attempt++) {
            try {
                if ($automatic) {
                    $data['reg_no'] = Project::nextRegNo();
                }

                return Project::create($data);
            } catch (UniqueConstraintViolationException $e) {
                if (! $automatic || $attempt >= 5) {
                    throw ValidationException::withMessages(['reg_no' => 'Nomor registrasi sudah dipakai.']);
                }
            }
        }
    }

    public function edit(int $id): View
    {
        $project = Project::findOrFail($id);

        return view('projects.form', ['project' => $project, 'technicians' => $this->technicians($project->pic_user_id)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $oldOffer = Project::findOrFail($id)->offer_path;

        $this->withUpload($request, 'offer', 'penawaran', $oldOffer, fn (?string $path) => DB::transaction(function () use ($request, $id, $path) {
            $project = Project::lockForUpdate()->findOrFail($id);
            $data = $this->validated($request, $project) + $this->offer($request, $path);
            $data['reg_no'] = $data['reg_no'] ?: $project->reg_no;

            $requested = (int) $project->kasbons()->sum('amount');
            if ($data['kasbon_limit'] > 0 && $data['kasbon_limit'] !== $project->kasbon_limit && $data['kasbon_limit'] < $requested) {
                throw ValidationException::withMessages([
                    'kasbon_limit' => 'Batas tidak boleh di bawah total kas bon yang sudah ada, '.rupiah($requested).'.',
                ]);
            }

            if ($data['pic_user_id'] !== $project->pic_user_id && ! $request->boolean('confirm_reassign')) {
                $left = $project->kasbons()->withSpent()->get()->sum(fn (Kasbon $k) => $k->remaining);
                if ($left > 0) {
                    throw ValidationException::withMessages([
                        'confirm_reassign' => "{$project->pic->name} masih memegang sisa kas bon ".rupiah($left)
                            .' di project ini. Setelah diganti, pemakaiannya hanya bisa dicatat oleh manager.',
                    ]);
                }
            }

            $project->update($data);
        }));

        return redirect()->route('projects.show', $id)->with('success', 'Project diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $project = Project::findOrFail($id);

        $deleted = DB::transaction(function () use ($id) {
            $locked = Project::lockForUpdate()->findOrFail($id);

            return $locked->hasRecords() ? false : $locked->delete();
        });

        if ($deleted && $project->offer_path) {
            Storage::disk('local')->delete($project->offer_path);
        }

        return $deleted
            ? redirect()->route('projects.index')->with('success', 'Project dihapus.')
            : back()->with('error', 'Project ini sudah punya transaksi, jadi tidak bisa dihapus.');
    }

    /** Kolom berkas penawaran, atau kosong jika tidak ada unggahan baru. */
    private function offer(Request $request, ?string $path): array
    {
        return $path ? ['offer_path' => $path, 'offer_name' => mb_substr($request->file('offer')->getClientOriginalName(), -200)] : [];
    }

    private function visible(User $user): Builder
    {
        return Project::visibleTo($user)->when(! $user->isManager(), fn (Builder $q) => $q->select(self::TECHNICIAN_COLUMNS));
    }

    /** Teknisi aktif, ditambah penanggung jawab saat ini. */
    private function technicians(?int $currentId = null): Collection
    {
        return User::where('role', User::TEKNISI)
            ->where(fn (Builder $q) => $q->where('is_active', true)->orWhere('id', $currentId))
            ->orderBy('name')->get(['id', 'name', 'username']);
    }

    private function validated(Request $request, ?Project $project = null): array
    {
        $money = 'nullable|integer|min:0|max:'.config('getproject.max_money');

        $data = $request->validate([
            'reg_no' => ['nullable', 'string', 'max:100', Rule::unique('projects')->ignore($project)],
            'po_no' => 'required|string|max:100',
            'letter_date' => 'nullable|date_format:Y-m-d',
            'name' => 'required|string|max:200',
            'client' => 'nullable|string|max:200',
            'pic_user_id' => ['required', 'integer', Rule::in($this->technicians($project?->pic_user_id)->pluck('id'))],
            'value' => $money,
            'kasbon_limit' => $money,
            'start_date' => 'nullable|date_format:Y-m-d',
            'notes' => 'nullable|string|max:2000',
            'offer' => ['nullable', ...OfferController::rules()],
        ], OfferController::messages());
        unset($data['offer']);

        return [
            ...$data,
            'reg_no' => $data['reg_no'] ?? '',
            'pic_user_id' => (int) $data['pic_user_id'],
            'value' => (int) ($data['value'] ?? 0),
            'kasbon_limit' => (int) ($data['kasbon_limit'] ?? 0),
        ];
    }
}
