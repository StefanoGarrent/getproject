@props(['title', 'landscape' => false, 'notice' => null])
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $title }}</title>
<style>
    @page { size: A4 {{ $landscape ? 'landscape' : 'portrait' }}; margin: {{ $landscape ? '10mm' : '14mm' }}; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e5e7eb; color: #0f172a; font: {{ $landscape ? '11px' : '13px' }}/1.5 Arial, "Helvetica Neue", sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    .bar { display: flex; justify-content: flex-end; align-items: center; gap: 8px; padding: 12px 16px; font-size: 13px; flex-wrap: wrap; }
    .bar button, .bar a { font: inherit; padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; color: #0f172a; cursor: pointer; text-decoration: none; }
    .bar .main { background: #155dfc; border-color: #155dfc; color: #fff; }
    .bar p { margin: 0 auto 0 0; color: #92400e; }
    .sheet { width: {{ $landscape ? '297mm' : '210mm' }}; max-width: 100%; margin: 0 auto 24px; padding: {{ $landscape ? '10mm' : '14mm' }}; background: #fff; }
    h1, h2, h3, p { margin: 0; }
    .muted { color: #64748b; }
    .row { display: flex; justify-content: space-between; gap: 24px; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; font-weight: 600; }
    .r { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    @media screen and (max-width: 640px) { .sheet { padding: 16px; overflow-x: auto; } .row { flex-direction: column; gap: 12px; } }
    @media print { body { background: #fff; } .bar { display: none; } .sheet { width: auto; margin: 0; padding: 0; } }
    {{ $style ?? '' }}
</style>
</head>
<body>
<div class="bar">
    @if ($notice)<p>{{ $notice }} <a href="{{ route('settings') }}">Buka pengaturan</a></p>@endif
    <button type="button" class="main" onclick="window.print()">Cetak / Simpan PDF</button>
    <button type="button" onclick="window.close()">Tutup</button>
</div>
<main class="sheet">{{ $slot }}</main>
</body>
</html>
