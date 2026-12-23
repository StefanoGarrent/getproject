<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Purchase;
use App\Services\Csv;
use App\Services\KasbonPicker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseController extends Controller
{
    use Concerns\FiltersRecords, Concerns\SavesRecords;

    public function __construct(private KasbonPicker $kasbons) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = $this->filtered($request);

        return view('purchases.index', [
            'total' => (int) (clone $query)->sum('total'),
            'purchases' => $query->with('project:id,reg_no,name,pic_user_id', 'kasbon:id,holder_name')
                ->orderByDesc('date')->orderByDesc('id')->paginate(25)->withQueryString(),
            'projects' => $this->projectOptions($user),
        ]);
    }

    public function export(Request $request, Csv $csv): StreamedResponse
    {
        $rows = $this->filtered($request)->with('project:id,reg_no,name', 'kasbon:id,holder_name')->latest('date')->latest('id')->lazy();

        return $csv->download('pembelian', ['Tanggal', 'Nomor registrasi', 'Project', 'Barang', 'Jumlah', 'Harga satuan', 'Total', 'Supplier', 'Dari kas bon', 'Catatan'],
            $rows->map(fn (Purchase $r) => [
                $r->date->format('Y-m-d'), $r->project->reg_no, $r->project->name, $r->item, (float) $r->qty,
                $r->unit_price, $r->total, $r->supplier, $r->kasbon?->holder_name, $r->notes,
            ]));
    }

    private function filtered(Request $request): Builder
    {
        return $this->applyFilters(Purchase::visibleTo($request->user()), $request, ['item', 'supplier', 'notes']);
    }

    public function create(Request $request): View
    {
        return $this->form($request, new Purchase([
            'date' => today(), 'qty' => 1,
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
        $purchase = Purchase::findOrFail($id);
        $purchase->delete();
        if ($purchase->photo_path) {
            Storage::disk('local')->delete($purchase->photo_path);
        }

        return redirect()->route('purchases.index')->with('success', 'Pembelian dihapus.');
    }

    private function form(Request $request, Purchase $purchase): View
    {
        return view('purchases.form', [
            'purchase' => $purchase,
            'projects' => $this->projectOptions($request->user()),
            'kasbons' => $this->kasbons->options($request->user()),
        ]);
    }

    private function editable(Request $request, int $id): Purchase
    {
        $purchase = Purchase::visibleTo($request->user())->findOrFail($id);
        abort_unless($purchase->editableBy($request->user()), 403, 'Anda hanya bisa mengedit pembelian yang Anda buat.');

        return $purchase;
    }

    private function save(Request $request, ?Purchase $purchase): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'project_id' => 'required|integer',
            'kasbon_id' => 'nullable|integer',
            'item' => 'required|string|max:200',
            'qty' => 'required|numeric|decimal:0,2|min:0.01|max:1000000',
            'unit_price' => $this->moneyRule(),
            'supplier' => 'nullable|string|max:200',
            'notes' => 'nullable|string|max:2000',
            'photo' => $this->photoRule(),
        ]);
        unset($data['photo']);
        $data['total'] = $this->total((string) $data['qty'], (string) $data['unit_price']);

        $this->withPhoto($request, $purchase?->photo_path, fn (?string $photo) => $this->withProject(
            $user, (int) $data['project_id'], $purchase?->project_id,
            function (Project $project) use ($user, $data, $purchase, $photo) {
                $data['kasbon_id'] = $this->kasbons->resolve($user, $project, (int) ($data['kasbon_id'] ?? 0))?->id;
                if ($photo) {
                    $data['photo_path'] = $photo;
                }

                return $purchase
                    ? $purchase->update($data)
                    : Purchase::create($data + ['created_by' => $user->id]);
            }
        ));

        return redirect()->route('purchases.index')->with('success', $purchase ? 'Pembelian diperbarui.' : 'Pembelian tercatat.');
    }

    /** Hitung dengan bilangan tepat, dibulatkan ke rupiah terdekat. */
    private function total(string $qty, string $price): int
    {
        $total = bcround(bcmul($qty, $price, 2), 0);

        if (bccomp($total, (string) config('getproject.max_money')) > 0) {
            throw ValidationException::withMessages(['unit_price' => 'Total pembelian terlalu besar. Periksa jumlah dan harga.']);
        }

        return (int) $total;
    }
}
