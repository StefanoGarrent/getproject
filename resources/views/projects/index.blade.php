@php $manager = auth()->user()->isManager(); @endphp
<x-layout :title="$manager ? 'Project' : 'Project Saya'">
    @if ($manager)
        <x-slot:actions>
            <a href="{{ route('projects.export', request()->query()) }}" class="btn">Ekspor CSV</a>
            <a href="{{ route('projects.create') }}" class="btn btn-primary">Daftarkan project</a>
        </x-slot:actions>
    @endif
    <x-filters :dates="false">
        @if ($manager)
            <div class="w-full sm:w-52"><label class="label" for="pic">Penanggung jawab</label>
                <select id="pic" name="pic" class="input"><option value="">Semua</option>
                    @foreach ($technicians as $t)<option value="{{ $t->id }}" @selected(request()->query('pic') === (string) $t->id)>{{ $t->name }}</option>@endforeach
                </select></div>
        @endif
    </x-filters>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Project</th><th>Klien</th>@if ($manager)<th>Penanggung jawab</th><th class="num">Nilai project</th>@endif<th class="num">Batas kas bon</th>@if ($manager)<th></th>@endif</tr></thead>
        <tbody>
        @forelse ($projects as $p)
            <tr>
                <td class="min-w-48"><a href="{{ route('projects.show', $p->id) }}" class="link">{{ $p->name }}</a><div class="text-xs text-slate-500">{{ $p->reg_no }} · PO {{ $p->po_no }}</div></td>
                <td>{{ $p->client ?: '-' }}</td>
                @if ($manager)<td>{{ $p->pic->name }}</td><td class="num">{{ rupiah($p->value) }}</td>@endif
                <td class="num">{{ $p->kasbon_limit ? rupiah($p->kasbon_limit) : 'Tanpa batas' }}</td>
                @if ($manager)<td class="num"><a href="{{ route('projects.edit', $p->id) }}" class="btn btn-sm">Edit</a>
                    <x-delete :action="route('projects.destroy', $p->id)" confirm="Hapus project {{ $p->reg_no }}?" /></td>@endif
            </tr>
        @empty
            <tr><td colspan="6" class="py-8 text-center text-slate-500">{{ request()->query() ? 'Tidak ada project yang cocok.' : ($manager ? 'Belum ada project.' : 'Anda belum ditunjuk sebagai penanggung jawab project.') }}</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="mt-4">{{ $projects->links() }}</div>
</x-layout>
