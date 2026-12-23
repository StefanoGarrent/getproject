<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Project;
use App\Services\KasbonPicker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    use Concerns\FiltersRecords, Concerns\SavesRecords;

    public function __construct(private KasbonPicker $kasbons) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $category = $this->text($request, 'category');
        $query = $this->applyFilters(Expense::visibleTo($user), $request, ['description', 'category'])
            ->when(in_array($category, Expense::CATEGORIES, true), fn ($q) => $q->where('category', $category));

        return view('expenses.index', [
            'total' => (int) (clone $query)->sum('amount'),
            'expenses' => $query->with('project:id,reg_no,name,pic_user_id', 'kasbon:id,holder_name')
                ->orderByDesc('date')->orderByDesc('id')->paginate(25)->withQueryString(),
            'projects' => $this->projectOptions($user),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Expense([
            'date' => today(),
            'project_id' => $request->integer('project_id') ?: null,
            'kasbon_id' => $request->integer('kasbon_id') ?: null,
        ]));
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
        Expense::findOrFail($id)->delete();

        return redirect()->route('expenses.index')->with('success', 'Biaya operasional dihapus.');
    }

    private function form(Request $request, Expense $expense): View
    {
        return view('expenses.form', [
            'expense' => $expense,
            'projects' => $this->projectOptions($request->user()),
            'kasbons' => $this->kasbons->options($request->user()),
        ]);
    }

    private function editable(Request $request, int $id): Expense
    {
        $expense = Expense::visibleTo($request->user())->findOrFail($id);
        abort_unless($expense->editableBy($request->user()), 403, 'Anda hanya bisa mengedit biaya yang Anda buat.');

        return $expense;
    }

    private function save(Request $request, ?Expense $expense): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'project_id' => 'required|integer',
            'kasbon_id' => 'nullable|integer',
            'category' => ['required', Rule::in(Expense::CATEGORIES)],
            'description' => 'required|string|max:500',
            'amount' => $this->moneyRule(1),
        ]);

        $this->withProject($user, (int) $data['project_id'], $expense?->project_id, function (Project $project) use ($user, $data, $expense) {
            $data['kasbon_id'] = $this->kasbons->resolve($user, $project, (int) ($data['kasbon_id'] ?? 0))?->id;

            return $expense ? $expense->update($data) : Expense::create($data + ['created_by' => $user->id]);
        });

        return redirect()->route('expenses.index')->with('success', $expense ? 'Biaya operasional diperbarui.' : 'Biaya operasional tercatat.');
    }
}
