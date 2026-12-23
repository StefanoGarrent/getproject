<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Biaya jasa. Semua rutenya hanya untuk manager. */
class ServiceController extends Controller
{
    use Concerns\FiltersRecords, Concerns\SavesRecords;

    public function index(Request $request): View
    {
        $status = $this->text($request, 'status');
        $query = $this->applyFilters(Service::query(), $request, ['service', 'vendor', 'notes'])
            ->when(isset(Service::STATUSES[$status]), fn ($q) => $q->where('status', $status));

        return view('services.index', [
            'total' => (int) (clone $query)->sum('amount'),
            'services' => $query->with('project:id,reg_no,name')
                ->orderByDesc('date')->orderByDesc('id')->paginate(25)->withQueryString(),
            'projects' => $this->projectOptions($request->user()),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Service([
            'date' => today(), 'status' => 'belum', 'project_id' => $request->integer('project_id') ?: null,
        ]));
    }

    public function store(Request $request): RedirectResponse
    {
        Service::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('services.index')->with('success', 'Biaya jasa tercatat.');
    }

    public function edit(Request $request, int $id): View
    {
        return $this->form($request, Service::findOrFail($id));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        Service::findOrFail($id)->update($this->validated($request));

        return redirect()->route('services.index')->with('success', 'Biaya jasa diperbarui.');
    }

    public function destroy(int $id): RedirectResponse
    {
        Service::findOrFail($id)->delete();

        return redirect()->route('services.index')->with('success', 'Biaya jasa dihapus.');
    }

    private function form(Request $request, Service $service): View
    {
        return view('services.form', ['service' => $service, 'projects' => $this->projectOptions($request->user())]);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'project_id' => 'required|integer|exists:projects,id',
            'service' => 'required|string|max:200',
            'vendor' => 'nullable|string|max:200',
            'amount' => $this->moneyRule(1),
            'status' => ['required', Rule::in(array_keys(Service::STATUSES))],
            'notes' => 'nullable|string|max:2000',
        ]);
    }
}
