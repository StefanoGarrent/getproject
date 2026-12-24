@php
    $one = $groups->count() === 1 ? $groups->first()['project'] : null;
    $percent = fn (?float $m) => $m === null ? '-' : number_format($m, 1, ',', '.').'%';
@endphp
<x-print title="Laporan Realisasi Project{{ $one ? ' '.$one->reg_no : '' }}" landscape>
    <x-slot:style>
    .head { padding-bottom: 8px; margin-bottom: 12px; border-bottom: 3px solid #0f172a; align-items: flex-end; }
    .head h1 { font-size: 18px; }
    .stats { display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; margin-bottom: 14px; }
    .stats div { border: 1px solid #e2e8f0; border-radius: 6px; padding: 6px 8px; }
    .stats b { display: block; font-size: 13px; }
    .group { margin-bottom: 18px; }
    .group h2 { font-size: 14px; }
    .group h2, .group > p { break-after: avoid; }
    .group h3 { margin: 10px 0 2px; font-size: 11px; break-after: avoid; }
    .group th { border-bottom: 1px solid #0f172a; padding: 3px 6px; font-size: 10px; }
    .group td { border-bottom: 1px solid #e2e8f0; padding: 3px 6px; vertical-align: top; }
    .group tr { break-inside: avoid; }
    thead { display: table-header-group; }
    @media screen and (max-width: 640px) { .stats { grid-template-columns: repeat(2, 1fr); } }
    </x-slot:style>
    <header class="row head">
        <div><h1>Laporan Realisasi Project</h1><p class="muted">{{ $company['company_name'] ?: 'GetProject' }}{{ $one ? ' · '.$one->label() : ' · Semua project' }}</p></div>
        <p class="muted">Dicetak {{ tanggal(now()) }}</p>
    </header>
    <section class="stats">
        @foreach (['value' => 'Nilai project', 'out' => 'Total uang keluar', 'profit' => 'Laba', 'margin' => 'Margin', 'requested' => 'Kas bon diminta', 'spent' => 'Kas bon dipakai', 'returned' => 'Kas bon dikembalikan', 'remaining' => 'Sisa kas bon', 'over' => 'Kelebihan kas bon'] as $key => $label)
            <div><span class="muted">{{ $label }}</span><b>{{ $key === 'margin' ? $percent($totals[$key]) : rupiah($totals[$key]) }}</b></div>
        @endforeach
    </section>
    @forelse ($groups as ['project' => $p, 'totals' => $t])
        <section class="group">
            @unless ($one)<h2>{{ $p->label() }}</h2>@endunless
            <p class="muted">PO {{ $p->po_no }} · Klien: {{ $p->client ?: '-' }} · Penanggung jawab: {{ $p->pic->name }}@unless ($one) · Nilai {{ rupiah($t['value']) }} · Keluar {{ rupiah($t['out']) }} · Laba {{ rupiah($t['profit']) }} ({{ $percent($t['margin']) }})@endunless</p>
            <x-report-tables :project="$p" plain />
        </section>
    @empty<p class="muted">Belum ada project.</p>@endforelse
</x-print>
