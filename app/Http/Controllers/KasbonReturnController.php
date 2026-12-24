<?php

namespace App\Http\Controllers;

use App\Models\Kasbon;
use App\Models\KasbonReturn;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Pengembalian sisa kas bon. Hanya manager, karena ia yang menerima uangnya. */
class KasbonReturnController extends Controller
{
    use Concerns\SavesRecords;

    public function store(Request $request, int $id): RedirectResponse
    {
        $kasbon = Kasbon::findOrFail($id);
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$kasbon->date->format('Y-m-d'), 'before_or_equal:today'],
            'amount' => $this->moneyRule(1),
            'notes' => 'nullable|string|max:500',
        ], [
            'date.after_or_equal' => 'Tanggal tidak boleh sebelum kas bon dibuat ('.$kasbon->date->format('d/m/Y').').',
            'date.before_or_equal' => 'Tanggal tidak boleh sesudah hari ini.',
        ]);

        $this->withProject($request->user(), $kasbon->project_id, null, function (Project $project) use ($request, $data, $id) {
            $left = Kasbon::withSpent()->findOrFail($id)->remaining;
            if ((int) $data['amount'] > $left) {
                throw ValidationException::withMessages(['amount' => $left ? 'Sisa kas bon ini hanya '.rupiah($left).'.' : 'Kas bon ini sudah tidak punya sisa.']);
            }

            return KasbonReturn::create($data + ['kasbon_id' => $id, 'created_by' => $request->user()->id]);
        });

        return redirect()->route('kasbons.show', $id)->with('success', 'Pengembalian '.rupiah((int) $data['amount']).' tercatat.');
    }

    public function destroy(Request $request, int $id, int $returnId): RedirectResponse
    {
        $kasbon = Kasbon::findOrFail($id);
        $this->withProject($request->user(), $kasbon->project_id, null, fn () => KasbonReturn::where('kasbon_id', $id)->findOrFail($returnId)->delete());

        return redirect()->route('kasbons.show', $id)->with('success', 'Pengembalian dihapus.');
    }
}
