@php
    $user = auth()->user();
    $rows = $kasbon->purchases->map(fn ($r) => ['date' => $r->date, 'kind' => 'Pembelian', 'text' => $r->item.' ('.jumlah($r->qty).' × '.rupiah($r->unit_price).')', 'amount' => $r->total, 'photo' => $r->photo_path ? route('photo', ['pembelian', $r->id]) : null])
        ->concat($kasbon->expenses->map(fn ($r) => ['date' => $r->date, 'kind' => $r->category, 'text' => $r->description, 'amount' => $r->amount, 'photo' => null]))->sortBy('date');
    $canSpend = $user->isManager() || $kasbon->user_id === $user->id;
    $query = ['project_id' => $kasbon->project_id, 'kasbon_id' => $kasbon->id];
@endphp
<x-layout title="Kas bon {{ $kasbon->holder_name }}">
    <x-slot:actions>
        @if ($canSpend)
            <a href="{{ route('purchases.create', $query) }}" class="btn btn-primary">Catat pembelian</a>
            <a href="{{ route('expenses.create', $query) }}" class="btn btn-primary">Catat operasional</a>
        @endif
        @if ($kasbon->editableBy($user))<a href="{{ route('kasbons.edit', $kasbon->id) }}" class="btn">Edit</a>@endif
    </x-slot:actions>
    <div class="mb-5 grid grid-cols-2 gap-3 sm:grid-cols-3">
        <x-stat label="Diminta" :value="rupiah($kasbon->amount)" />
        <x-stat label="Dipakai" :value="rupiah($kasbon->spent)" />
        @if ($kasbon->over > 0)<x-stat label="Kelebihan" :value="rupiah($kasbon->over)" tone="bad" note="Pengeluaran melebihi kas bon." />
        @else<x-stat label="Sisa" :value="rupiah($kasbon->remaining)" />@endif
    </div>
    <dl class="card mb-5 grid gap-4 p-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div><dt class="text-slate-500">Project</dt><dd class="mt-0.5"><a class="link" href="{{ route('projects.show', $kasbon->project_id) }}">{{ $kasbon->project->label() }}</a></dd></div>
        <div><dt class="text-slate-500">Tanggal</dt><dd class="mt-0.5 font-medium">{{ $kasbon->date->format('d/m/Y') }}</dd></div>
        <div><dt class="text-slate-500">Keperluan / catatan</dt><dd class="mt-0.5 font-medium break-words">{{ $kasbon->notes ?: '-' }}</dd></div>
        <div><dt class="text-slate-500">Foto bukti</dt><dd class="mt-0.5">@if ($kasbon->photo_path)<a class="link" target="_blank" href="{{ route('photo', ['kasbon', $kasbon->id]) }}">Lihat foto</a>@else-@endif</dd></div>
    </dl>
    <h2 class="mb-2 font-semibold">Pemakaian</h2>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Tanggal</th><th>Jenis</th><th>Uraian</th><th>Foto</th><th class="num">Jumlah</th></tr></thead>
        <tbody>@forelse ($rows as $r)
            <tr><td>{{ $r['date']->format('d/m/Y') }}</td><td>{{ $r['kind'] }}</td><td>{{ $r['text'] }}</td><td>@if ($r['photo'])<a class="link" target="_blank" href="{{ $r['photo'] }}">Lihat</a>@else-@endif</td><td class="num">{{ rupiah($r['amount']) }}</td></tr>
        @empty<tr><td colspan="5" class="text-slate-500">Belum dipakai.</td></tr>@endforelse</tbody>
        @if ($rows->isNotEmpty())<tfoot><tr><td colspan="4">Total dipakai</td><td class="num">{{ rupiah($kasbon->spent) }}</td></tr></tfoot>@endif
    </table></div>
    <p class="mt-3 text-sm text-slate-500">Uang sisa yang sudah dikembalikan, atau kelebihan yang sudah diganti kantor, tidak dicatat di sini.</p>
</x-layout>
