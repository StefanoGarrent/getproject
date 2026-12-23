@php $user = auth()->user(); @endphp
<x-layout title="Pembelian">
    <x-slot:actions>
        @if ($user->isManager())<a href="{{ route('purchases.export', request()->query()) }}" class="btn">Ekspor CSV</a>@endif
        <a href="{{ route('purchases.create') }}" class="btn btn-primary">Catat pembelian</a>
    </x-slot:actions>
    <x-filters :$projects />
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Tanggal</th><th>Project</th><th>Barang</th><th>Dari kas bon</th><th>Foto</th><th class="num">Total</th><th></th></tr></thead>
        <tbody>
        @forelse ($purchases as $r)
            <tr>
                <td>{{ $r->date->format('d/m/Y') }}</td>
                <td class="min-w-44">{{ $r->project->name }}<div class="text-xs text-slate-500">{{ $r->project->reg_no }}</div></td>
                <td class="min-w-40">{{ $r->item }}<div class="text-xs text-slate-500">{{ jumlah($r->qty) }} × {{ rupiah($r->unit_price) }}{{ $r->supplier ? ' · '.$r->supplier : '' }}</div></td>
                <td>{{ $r->kasbon?->holder_name ?? '-' }}</td>
                <td>@if ($r->photo_path)<a class="link" target="_blank" href="{{ route('photo', ['pembelian', $r->id]) }}">Lihat</a>@else-@endif</td>
                <td class="num">{{ rupiah($r->total) }}</td>
                <td class="num">@if ($r->editableBy($user))<a href="{{ route('purchases.edit', $r->id) }}" class="btn btn-sm">Edit</a>@endif
                    @if ($user->isManager())<x-delete :action="route('purchases.destroy', $r->id)" confirm="Hapus pembelian ini?" />@endif</td>
            </tr>
        @empty<tr><td colspan="7" class="py-8 text-center text-slate-500">Tidak ada pembelian.</td></tr>@endforelse
        </tbody>
        @if ($total)<tfoot><tr><td colspan="5">Total</td><td class="num">{{ rupiah($total) }}</td><td></td></tr></tfoot>@endif
    </table></div>
    <div class="mt-4">{{ $purchases->links() }}</div>
</x-layout>
