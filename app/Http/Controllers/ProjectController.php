<?php

namespace App\Http\Controllers;

use App\Models\Kasbon;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProjectController extends Controller
{
    use Concerns\FiltersRecords;

    /** Kolom yang boleh diterima halaman teknisi. Nilai dan catatan sengaja tidak ada. */
    private const TECHNICIAN_COLUMNS = ['id', 'reg_no', 'po_no', 'name', 'client', 'pic_user_id', 'kasbon_limit', 'start_date'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $search = $this->text($request, 'q');
        $pic = $this->text($request, 'pic');

        $projects = $this->visible($user)
            ->with('pic:id,name')
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->where(fn (Builder $q) => $q->where('name', 'like', $like)->orWhere('reg_no', 'like', $like)
                    ->orWhere('po_no', 'like', $like)->orWhere('client', 'like', $like));
            })
            ->when($user->isManager() && ctype_digit($pic), fn (Builder $q) => $q->where('pic_user_id', $pic))
            ->orderByDesc('id')->paginate(25)->withQueryString();

        return view('projects.index', ['projects' => $projects, 'technicians' => $user->isManager() ? $this->technicians() : collect()]);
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
        $automatic = blank($data['reg_no']);

        // Dua project yang didaftarkan bersamaan bisa mendapat nomor yang sama; ambil nomor berikutnya.
        for ($attempt = 1; ; $attempt++) {
            try {
                if ($automatic) {
                    $data['reg_no'] = Project::nextRegNo();
                }
                $project = Project::create($data);
                break;
            } catch (UniqueConstraintViolationException $e) {
                if (! $automatic || $attempt >= 5) {
                    throw ValidationException::withMessages(['reg_no' => 'Nomor registrasi sudah dipakai.']);
                }
            }
        }

        return redirect()->route('projects.show', $project->id)
            ->with('success', "Project {$project->reg_no} terdaftar. Penanggung jawab: {$project->pic->name}.");
    }

    public function edit(int $id): View
    {
        $project = Project::findOrFail($id);

        return view('projects.form', ['project' => $project, 'technicians' => $this->technicians($project->pic_user_id)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $project = Project::lockForUpdate()->findOrFail($id);
            $data = $this->validated($request, $project);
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
        });

        return redirect()->route('projects.show', $id)->with('success', 'Project diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($id) {
            $project = Project::lockForUpdate()->findOrFail($id);

            return $project->hasRecords() ? false : $project->delete();
        });

        return $deleted
            ? redirect()->route('projects.index')->with('success', 'Project dihapus.')
            : back()->with('error', 'Project ini sudah punya transaksi, jadi tidak bisa dihapus.');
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
        ]);

        return [
            ...$data,
            'reg_no' => $data['reg_no'] ?? '',
            'pic_user_id' => (int) $data['pic_user_id'],
            'value' => (int) ($data['value'] ?? 0),
            'kasbon_limit' => (int) ($data['kasbon_limit'] ?? 0),
        ];
    }
}
