@props(['project', 'plain' => false])
@php
    $d = fn ($r) => $r->date->format('d/m/Y');
    $sections = [
        ['Kas bon', ['Tanggal', 'Pemegang', '#Diminta', '#Dipakai', '#Dikembalikan', '#Sisa', '#Kelebihan'], $project->kasbons->map(fn ($k) => [$d($k), $k->holder_name, rupiah($k->amount), rupiah($k->spent), rupiah($k->returned), rupiah($k->remaining), rupiah($k->over)])],
        ['Pembelian', ['Tanggal', 'Barang', 'Supplier', 'Dari kas bon', '#Jumlah', '#Harga', '#Total'], $project->purchases->map(fn ($r) => [$d($r), $r->item, $r->supplier ?: '-', $r->kasbon?->holder_name ?? '-', jumlah($r->qty), rupiah($r->unit_price), rupiah($r->total)])],
        ['Operasional', ['Tanggal', 'Kategori', 'Keterangan', 'Dari kas bon', '#Jumlah'], $project->expenses->map(fn ($r) => [$d($r), $r->category, $r->description, $r->kasbon?->holder_name ?? '-', rupiah($r->amount)])],
        ['Jasa', ['Tanggal', 'Jasa', 'Vendor', 'Status bayar', '#Nilai'], $project->services->map(fn ($r) => [$d($r), $r->service, $r->vendor ?: '-', \App\Models\Service::STATUSES[$r->status], rupiah($r->amount)])],
    ];
    $num = $plain ? 'r' : 'num';
@endphp
@if ($plain && collect($sections)->every(fn ($s) => $s[2]->isEmpty()))<p class="muted">Belum ada kas bon atau pengeluaran.</p>@endif
@foreach ($sections as [$title, $columns, $rows])
    @continue($plain && $rows->isEmpty())
    <h3 class="{{ $plain ? '' : 'mt-4 mb-1 px-4 text-sm font-semibold' }}">{{ $title }}</h3>
    @if ($rows->isEmpty())
        <p class="{{ $plain ? 'muted' : 'px-4 pb-2 text-sm text-slate-500' }}">Tidak ada catatan.</p>
    @else
        <div @class(['table-wrap' => ! $plain])><table @class(['table' => ! $plain])>
            <thead><tr>@foreach ($columns as $c)<th class="{{ $c[0] === '#' ? $num : '' }}">{{ ltrim($c, '#') }}</th>@endforeach</tr></thead>
            <tbody>@foreach ($rows as $row)<tr>@foreach ($row as $i => $cell)<td class="{{ $columns[$i][0] === '#' ? $num : '' }}">{{ $cell }}</td>@endforeach</tr>@endforeach</tbody>
        </table></div>
    @endif
@endforeach
