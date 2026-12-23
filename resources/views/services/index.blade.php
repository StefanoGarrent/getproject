<x-layout title="Jasa">
    <x-slot:actions>
            <a href="{{ route('services.export', request()->query()) }}" class="btn">Ekspor CSV</a>
            <a href="{{ route('services.create') }}" class="btn btn-primary">Catat jasa</a>
        </x-slot:actions>
    <x-filters :$projects>
        <div class="w-full sm:w-44"><label class="label" for="status">Status bayar</label>
            <select id="status" name="status" class="input"><option value="">Semua</option>
                @foreach (\App\Models\Service::STATUSES as $key => $label)<option value="{{ $key }}" @selected(request()->query('status') === $key)>{{ $label }}</option>@endforeach
            </select></div>
    </x-filters>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Tanggal</th><th>Project</th><th>Jasa</th><th>Status bayar</th><th class="num">Nilai</th><th></th></tr></thead>
        <tbody>
        @forelse ($services as $r)
            <tr>
                <td>{{ $r->date->format('d/m/Y') }}</td>
                <td class="min-w-44">{{ $r->project->name }}<div class="text-xs text-slate-500">{{ $r->project->reg_no }}</div></td>
                <td class="min-w-40">{{ $r->service }}<div class="text-xs text-slate-500">{{ $r->vendor }}</div></td>
                <td><span class="badge {{ $r->status === 'lunas' ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-800' }}">{{ \App\Models\Service::STATUSES[$r->status] }}</span></td>
                <td class="num">{{ rupiah($r->amount) }}</td>
                <td class="num"><a href="{{ route('services.edit', $r->id) }}" class="btn btn-sm">Edit</a> <x-delete :action="route('services.destroy', $r->id)" confirm="Hapus biaya jasa ini?" /></td>
            </tr>
        @empty<tr><td colspan="6" class="py-8 text-center text-slate-500">Tidak ada biaya jasa.</td></tr>@endforelse
        </tbody>
        @if ($total)<tfoot><tr><td colspan="4">Total</td><td class="num">{{ rupiah($total) }}</td><td></td></tr></tfoot>@endif
    </table></div>
    <div class="mt-4">{{ $services->links() }}</div>
</x-layout>
