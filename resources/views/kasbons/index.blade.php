@php $user = auth()->user(); @endphp
<x-layout title="Kas Bon">
    <x-slot:actions>
        @if ($user->isManager())<a href="{{ route('kasbons.export', request()->query()) }}" class="btn">Ekspor CSV</a>@endif
        <a href="{{ route('kasbons.create') }}" class="btn btn-primary">Ajukan kas bon</a>
    </x-slot:actions>
    <x-filters :$projects />
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Tanggal</th><th>Project</th><th>Pemegang</th><th class="num">Diminta</th><th class="num">Dipakai</th><th class="num">Dikembalikan</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @forelse ($kasbons as $k)
            <tr>
                <td>{{ $k->date->format('d/m/Y') }}</td>
                <td class="min-w-44">{{ $k->project->name }}<div class="text-xs text-slate-500">{{ $k->project->reg_no }}</div></td>
                <td>{{ $k->holder_name }}</td><td class="num">{{ rupiah($k->amount) }}</td><td class="num">{{ rupiah($k->spent) }}</td><td class="num">{{ rupiah($k->returned) }}</td>
                <td><x-kasbon-status :kasbon="$k" /></td>
                <td class="num"><a href="{{ route('kasbons.show', $k->id) }}" class="btn btn-sm">Detail</a>
                    @if ($k->editableBy($user))<a href="{{ route('kasbons.edit', $k->id) }}" class="btn btn-sm">Edit</a>@endif
                    @if ($user->isManager())<x-delete :action="route('kasbons.destroy', $k->id)" confirm="Hapus kas bon ini?" />@endif</td>
            </tr>
        @empty<tr><td colspan="8" class="py-8 text-center text-slate-500">Tidak ada kas bon.</td></tr>@endforelse
        </tbody>
        @if ($total)<tfoot><tr><td colspan="3">Total diminta</td><td class="num">{{ rupiah($total) }}</td><td colspan="4"></td></tr></tfoot>@endif
    </table></div>
    <div class="mt-4">{{ $kasbons->links() }}</div>
</x-layout>
