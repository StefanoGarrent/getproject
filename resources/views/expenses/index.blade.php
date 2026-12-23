@php $user = auth()->user(); @endphp
<x-layout title="Operasional">
    <x-slot:actions>
        @if ($user->isManager())<a href="{{ route('expenses.export', request()->query()) }}" class="btn">Ekspor CSV</a>@endif
        <a href="{{ route('expenses.create') }}" class="btn btn-primary">Catat operasional</a>
    </x-slot:actions>
    <x-filters :$projects>
        <div class="w-full sm:w-44"><label class="label" for="category">Kategori</label>
            <select id="category" name="category" class="input"><option value="">Semua</option>
                @foreach (\App\Models\Expense::CATEGORIES as $c)<option @selected(request()->query('category') === $c)>{{ $c }}</option>@endforeach
            </select></div>
    </x-filters>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Tanggal</th><th>Project</th><th>Keterangan</th><th>Dari kas bon</th><th class="num">Jumlah</th><th></th></tr></thead>
        <tbody>
        @forelse ($expenses as $r)
            <tr>
                <td>{{ $r->date->format('d/m/Y') }}</td>
                <td class="min-w-44">{{ $r->project->name }}<div class="text-xs text-slate-500">{{ $r->project->reg_no }}</div></td>
                <td class="min-w-40">{{ $r->description }}<div class="text-xs text-slate-500">{{ $r->category }}</div></td>
                <td>{{ $r->kasbon?->holder_name ?? '-' }}</td><td class="num">{{ rupiah($r->amount) }}</td>
                <td class="num">@if ($r->editableBy($user))<a href="{{ route('expenses.edit', $r->id) }}" class="btn btn-sm">Edit</a>@endif
                    @if ($user->isManager())<x-delete :action="route('expenses.destroy', $r->id)" confirm="Hapus biaya ini?" />@endif</td>
            </tr>
        @empty<tr><td colspan="6" class="py-8 text-center text-slate-500">Tidak ada biaya operasional.</td></tr>@endforelse
        </tbody>
        @if ($total)<tfoot><tr><td colspan="4">Total</td><td class="num">{{ rupiah($total) }}</td><td></td></tr></tfoot>@endif
    </table></div>
    <div class="mt-4">{{ $expenses->links() }}</div>
</x-layout>
