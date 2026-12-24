<x-layout title="Dashboard">
    @if ($projects->isEmpty())
        <div class="card p-8 text-center text-slate-600">Anda belum ditunjuk sebagai penanggung jawab project.</div>
    @else
        <x-slot:actions><a href="{{ route('kasbons.create') }}" class="btn btn-primary">Ajukan kas bon</a></x-slot:actions>
        <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
            <x-stat label="Kas bon diminta" :value="rupiah($totals['requested'])" />
            <x-stat label="Sudah dipakai" :value="rupiah($totals['spent'])" />
            <x-stat label="Sisa kas bon" :value="rupiah($totals['remaining'])" />
            <x-stat label="Kelebihan kas bon" :value="rupiah($totals['over'])" :tone="$totals['over'] ? 'bad' : null" />
        </div>
        <h2 class="mb-2 font-semibold">Project saya</h2>
        <div class="card table-wrap"><table class="table">
            <thead><tr><th>Project</th><th class="num">Diminta</th><th class="num">Dipakai</th><th class="num">Dikembalikan</th><th class="num">Sisa</th><th class="num">Kelebihan</th><th class="num">Sisa batas</th><th></th></tr></thead>
            <tbody>@foreach ($projects as $p)
                <tr>
                    <td class="min-w-48"><a class="link" href="{{ route('projects.show', $p['id']) }}">{{ $p['name'] }}</a><div class="text-xs text-slate-500">{{ $p['reg_no'] }}{{ $p['client'] ? ' · '.$p['client'] : '' }}</div></td>
                    @foreach (['requested', 'spent', 'returned', 'remaining', 'over'] as $key)<td class="num">{{ rupiah($p[$key]) }}</td>@endforeach
                    <td class="num">{{ $p['limit_left'] === null ? 'Tanpa batas' : rupiah($p['limit_left']) }}</td>
                    <td class="num"><a class="btn btn-sm" href="{{ route('kasbons.create', ['project_id' => $p['id']]) }}">Ajukan kas bon</a></td>
                </tr>
            @endforeach</tbody>
        </table></div>
    @endif
</x-layout>
