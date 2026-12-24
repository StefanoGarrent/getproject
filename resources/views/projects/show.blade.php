@php
    $manager = auth()->user()->isManager();
    $out = $purchases->sum('total') + $expenses->sum('amount') + ($services?->sum('amount') ?? 0);
@endphp
<x-layout :title="$project->name">
    <x-slot:actions>
        <a href="{{ route('kasbons.create', ['project_id' => $project->id]) }}" class="btn {{ $manager ? '' : 'btn-primary' }}">Ajukan kas bon</a>
        <a href="{{ route('purchases.create', ['project_id' => $project->id]) }}" class="btn">Catat pembelian</a>
        <a href="{{ route('expenses.create', ['project_id' => $project->id]) }}" class="btn">Catat operasional</a>
        @if ($manager)
            <a href="{{ route('services.create', ['project_id' => $project->id]) }}" class="btn">Catat jasa</a>
            <a href="{{ route('invoice', $project->id) }}" target="_blank" class="btn">Faktur</a>
            <a href="{{ route('projects.edit', $project->id) }}" class="btn">Edit project</a>
        @endif
    </x-slot:actions>
    <dl class="card mb-5 grid gap-4 p-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
        @foreach (array_filter([
            'Nomor registrasi' => $project->reg_no, 'Nomor PO / penawaran' => $project->po_no, 'Klien' => $project->client ?: '-',
            'Penanggung jawab' => $project->pic->name,
            'Batas kas bon' => $project->kasbon_limit ? rupiah($project->kasbon_limit) : 'Tanpa batas',
            'Tanggal mulai' => $project->start_date?->format('d/m/Y') ?? '-',
            'Tanggal penawaran' => $manager ? ($project->letter_date?->format('d/m/Y') ?? '-') : null,
            'Catatan' => $manager ? ($project->notes ?: '-') : null,
        ]) as $label => $text)
            <div><dt class="text-slate-500">{{ $label }}</dt><dd class="mt-0.5 font-medium break-words">{{ $text }}</dd></div>
        @endforeach
        @if ($manager && $project->offer_path)
            <div><dt class="text-slate-500">Berkas penawaran</dt><dd class="mt-0.5 break-words"><a class="link" target="_blank" href="{{ route('offers.show', $project->id) }}">{{ $project->offer_name }}</a></dd></div>
        @endif
    </dl>
    <div class="mb-6 grid grid-cols-2 gap-3 sm:grid-cols-3">
        @if ($manager)
            <x-stat label="Nilai project" :value="rupiah($project->value)" />
            <x-stat label="Total uang keluar" :value="rupiah($out)" />
            <x-stat label="Laba" :value="rupiah($project->value - $out)" :tone="$project->value < $out ? 'bad' : 'good'" />
        @endif
        <x-stat label="Kas bon diminta" :value="rupiah($kasbons->sum('amount'))" />
        <x-stat label="Sisa kas bon" :value="rupiah($kasbons->sum(fn ($k) => $k->remaining))" />
        <x-stat label="Kelebihan kas bon" :value="rupiah($over = $kasbons->sum(fn ($k) => $k->over))" :tone="$over ? 'bad' : null" />
    </div>
    <h2 class="mb-2 font-semibold">Kas bon</h2>
    <div class="card table-wrap mb-6"><table class="table">
        <thead><tr><th>Tanggal</th><th>Pemegang</th><th class="num">Diminta</th><th class="num">Dipakai</th><th class="num">Dikembalikan</th><th>Status</th></tr></thead>
        <tbody>@forelse ($kasbons as $k)
            <tr><td><a class="link" href="{{ route('kasbons.show', $k->id) }}">{{ $k->date->format('d/m/Y') }}</a></td><td>{{ $k->holder_name }}</td><td class="num">{{ rupiah($k->amount) }}</td><td class="num">{{ rupiah($k->spent) }}</td><td class="num">{{ rupiah($k->returned) }}</td><td><x-kasbon-status :kasbon="$k" /></td></tr>
        @empty<tr><td colspan="6" class="text-slate-500">Belum ada kas bon.</td></tr>@endforelse</tbody>
    </table></div>
    <h2 class="mb-2 font-semibold">Pembelian</h2>
    <div class="card table-wrap mb-6"><table class="table">
        <thead><tr><th>Tanggal</th><th>Barang</th><th>Dari kas bon</th><th class="num">Total</th></tr></thead>
        <tbody>@forelse ($purchases as $r)
            <tr><td>{{ $r->date->format('d/m/Y') }}</td><td>{{ $r->item }} <span class="text-slate-500">({{ jumlah($r->qty) }} × {{ rupiah($r->unit_price) }})</span></td><td>{{ $r->kasbon?->holder_name ?? '-' }}</td><td class="num">{{ rupiah($r->total) }}</td></tr>
        @empty<tr><td colspan="4" class="text-slate-500">Belum ada pembelian.</td></tr>@endforelse</tbody>
    </table></div>
    <h2 class="mb-2 font-semibold">Operasional</h2>
    <div class="card table-wrap mb-6"><table class="table">
        <thead><tr><th>Tanggal</th><th>Keterangan</th><th>Dari kas bon</th><th class="num">Jumlah</th></tr></thead>
        <tbody>@forelse ($expenses as $r)
            <tr><td>{{ $r->date->format('d/m/Y') }}</td><td>{{ $r->description }} <span class="text-slate-500">({{ $r->category }})</span></td><td>{{ $r->kasbon?->holder_name ?? '-' }}</td><td class="num">{{ rupiah($r->amount) }}</td></tr>
        @empty<tr><td colspan="4" class="text-slate-500">Belum ada biaya operasional.</td></tr>@endforelse</tbody>
    </table></div>
    @if ($manager)
        <h2 class="mb-2 font-semibold">Jasa</h2>
        <div class="card table-wrap"><table class="table">
            <thead><tr><th>Tanggal</th><th>Jasa</th><th>Status bayar</th><th class="num">Nilai</th></tr></thead>
            <tbody>@forelse ($services as $r)
                <tr><td>{{ $r->date->format('d/m/Y') }}</td><td>{{ $r->service }} <span class="text-slate-500">{{ $r->vendor }}</span></td><td>{{ \App\Models\Service::STATUSES[$r->status] }}</td><td class="num">{{ rupiah($r->amount) }}</td></tr>
            @empty<tr><td colspan="4" class="text-slate-500">Belum ada biaya jasa.</td></tr>@endforelse</tbody>
        </table></div>
    @endif
</x-layout>
