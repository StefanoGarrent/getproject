@php $percent = fn (?float $m) => $m === null ? '-' : number_format($m, 1, ',', '.').'%'; @endphp
<x-layout title="Dashboard">
    <x-slot:actions><a href="{{ route('projects.create') }}" class="btn btn-primary">Daftarkan project</a></x-slot:actions>
    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
        <x-stat label="Nilai project" :value="rupiah($totals['value'])" :note="$projects->count().' project'" />
        <x-stat label="Total uang keluar" :value="rupiah($totals['out'])" />
        <x-stat label="Laba" :value="rupiah($totals['profit'])" :note="'Margin '.$percent($totals['margin'])" :tone="$totals['profit'] < 0 ? 'bad' : 'good'" />
        <x-stat label="Pembelian" :value="rupiah($totals['purchases'])" />
        <x-stat label="Operasional" :value="rupiah($totals['expenses'])" />
        <x-stat label="Jasa" :value="rupiah($totals['services'])" />
        <x-stat label="Sisa kas bon" :value="rupiah($totals['remaining'])" note="Uang muka yang masih dipegang" />
        <x-stat label="Kelebihan kas bon" :value="rupiah($totals['over'])" note="Pengeluaran di atas uang muka" :tone="$totals['over'] ? 'bad' : null" />
        <x-stat label="Jasa belum dibayar" :value="rupiah($totals['unpaid'])" />
    </div>
    <h2 class="mb-2 font-semibold">Rekap per project</h2>
    <div class="card table-wrap mb-6"><table class="table">
        <thead><tr><th>Project</th><th>Penanggung jawab</th><th class="num">Nilai</th><th class="num">Pembelian</th><th class="num">Operasional</th><th class="num">Jasa</th><th class="num">Keluar</th><th class="num">Laba</th><th class="num">Margin</th></tr></thead>
        <tbody>
        @forelse ($projects as $p)
            <tr>
                <td class="min-w-48"><a class="link" href="{{ route('reports.index', ['project_id' => $p['id']]) }}">{{ $p['name'] }}</a><div class="text-xs text-slate-500">{{ $p['reg_no'] }}</div></td>
                <td>{{ $p['pic'] }}</td>
                @foreach (['value', 'purchases', 'expenses', 'services', 'out'] as $key)<td class="num">{{ rupiah($p[$key]) }}</td>@endforeach
                <td class="num {{ $p['profit'] < 0 ? 'text-red-700' : '' }}">{{ rupiah($p['profit']) }}</td><td class="num">{{ $percent($p['margin']) }}</td>
            </tr>
        @empty<tr><td colspan="9" class="py-8 text-center text-slate-500">Belum ada project. Daftarkan project pertama untuk memulai.</td></tr>@endforelse
        </tbody>
        @if ($projects->isNotEmpty())
            <tfoot><tr><td colspan="2">Total</td>@foreach (['value', 'purchases', 'expenses', 'services', 'out', 'profit'] as $key)<td class="num">{{ rupiah($totals[$key]) }}</td>@endforeach<td class="num">{{ $percent($totals['margin']) }}</td></tr></tfoot>
        @endif
    </table></div>
    <h2 class="mb-2 font-semibold">Kas bon per penanggung jawab</h2>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Nama</th><th class="num">Diminta</th><th class="num">Dipakai</th><th class="num">Dikembalikan</th><th class="num">Sisa</th><th class="num">Kelebihan</th></tr></thead>
        <tbody>@forelse ($holders as $h)
            <tr><td>{{ $h['name'] }}</td>@foreach (['requested', 'spent', 'returned', 'remaining', 'over'] as $key)<td class="num">{{ rupiah($h[$key]) }}</td>@endforeach</tr>
        @empty<tr><td colspan="6" class="text-slate-500">Belum ada kas bon.</td></tr>@endforelse</tbody>
    </table></div>
</x-layout>
