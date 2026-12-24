@php
    $percent = fn (?float $m) => $m === null ? '-' : number_format($m, 1, ',', '.').'%';
    $query = $selected ? ['project_id' => $selected] : [];
@endphp
<x-layout title="Laporan">
    <x-slot:actions>
        <a href="{{ route('reports.csv', $query) }}" class="btn">Ekspor CSV</a>
        <a href="{{ route('reports.print', $query) }}" target="_blank" class="btn btn-primary">Cetak / PDF</a>
    </x-slot:actions>
    <form method="get" class="mb-5 flex flex-wrap items-end gap-3">
        <div class="w-full sm:w-80"><label class="label" for="project_id">Project</label>
            <select id="project_id" name="project_id" class="input" onchange="this.form.requestSubmit()">
                <option value="">Semua project</option>
                @foreach ($projects as $p)<option value="{{ $p->id }}" @selected($selected === $p->id)>{{ $p->label() }}</option>@endforeach
            </select></div>
        <noscript><button class="btn">Terapkan</button></noscript>
    </form>
    <div class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat label="Nilai project" :value="rupiah($totals['value'])" />
        <x-stat label="Total uang keluar" :value="rupiah($totals['out'])" />
        <x-stat label="Laba" :value="rupiah($totals['profit'])" :note="'Margin '.$percent($totals['margin'])" :tone="$totals['profit'] < 0 ? 'bad' : 'good'" />
        <x-stat label="Jasa" :value="rupiah($totals['services'])" />
        <x-stat label="Pembelian" :value="rupiah($totals['purchases'])" :note="rupiah($totals['purchases_kasbon']).' dari kas bon'" />
        <x-stat label="Operasional" :value="rupiah($totals['expenses'])" :note="rupiah($totals['expenses_kasbon']).' dari kas bon'" />
        <x-stat label="Sisa kas bon" :value="rupiah($totals['remaining'])" :note="'dari '.rupiah($totals['requested']).' diminta'.($totals['returned'] ? ', '.rupiah($totals['returned']).' dikembalikan' : '')" />
        <x-stat label="Kelebihan kas bon" :value="rupiah($totals['over'])" :tone="$totals['over'] ? 'bad' : null" />
    </div>
    <div class="space-y-3">
        @forelse ($groups as ['project' => $p, 'totals' => $t])
            <details class="card overflow-hidden" @if ($selected) open @endif>
                <summary class="cursor-pointer px-4 py-3 hover:bg-slate-50">
                    <span class="font-medium">{{ $p->name }}</span>
                    <span class="block text-xs text-slate-500 sm:ml-2 sm:inline">{{ $p->reg_no }} · {{ $p->pic->name }}</span>
                    <span class="mt-1 block text-sm text-slate-600 tabular-nums">Nilai {{ rupiah($t['value']) }} · Keluar {{ rupiah($t['out']) }} · Laba {{ rupiah($t['profit']) }} · Margin {{ $percent($t['margin']) }}</span>
                </summary>
                <div class="border-t border-slate-200 pb-3">
                    <div class="flex flex-wrap gap-2 px-4 pt-3">
                        <a href="{{ route('projects.show', $p->id) }}" class="btn btn-sm">Buka project</a>
                        <a href="{{ route('reports.print', ['project_id' => $p->id]) }}" target="_blank" class="btn btn-sm">Cetak</a>
                        <a href="{{ route('reports.csv', ['project_id' => $p->id]) }}" class="btn btn-sm">CSV</a>
                        <a href="{{ route('invoice', $p->id) }}" target="_blank" class="btn btn-sm">Faktur</a>
                    </div>
                    <x-report-tables :project="$p" />
                </div>
            </details>
        @empty<div class="card p-8 text-center text-slate-500">Belum ada project.</div>@endforelse
    </div>
</x-layout>
