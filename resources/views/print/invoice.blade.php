@php $c = $company; @endphp
<x-print title="Faktur {{ $number }} - {{ $project->name }}" :notice="$c['company_name'] === '' ? 'Nama perusahaan belum diisi.' : null">
    <x-slot:style>
    .head { padding-bottom: 14px; border-bottom: 3px solid #0f172a; }
    .brand h1 { font-size: 20px; }
    .brand p { font-size: 12px; }
    .doc { text-align: right; flex: none; }
    .doc h2 { font-size: 26px; letter-spacing: 4px; }
    .facts { display: grid; grid-template-columns: auto auto; gap: 3px 18px; font-size: 12px; align-content: start; }
    .facts dd { margin: 0; font-weight: 600; text-align: right; }
    .facts dt, .label { color: #64748b; font-size: 12px; }
    .items { margin-top: 18px; }
    .items th { background: #0f172a; color: #fff; padding: 8px 10px; font-size: 12px; }
    .items td { padding: 11px 10px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
    .sum { width: 300px; max-width: 100%; margin: 12px 0 0 auto; }
    .sum td { padding: 6px 4px; }
    .sum .grand td { border-top: 2px solid #0f172a; font-size: 15px; font-weight: 700; padding-top: 10px; }
    .words { margin-top: 14px; padding: 9px 12px; border: 1px solid #e2e8f0; border-radius: 6px; background: #f8fafc; }
    .foot { margin-top: 24px; break-inside: avoid; }
    .foot > div:first-child { max-width: 60%; }
    .sign { text-align: center; min-width: 190px; }
    .sign b { display: block; margin-top: 60px; padding-top: 5px; border-top: 1px solid #0f172a; }
    @media screen and (max-width: 640px) { .doc { text-align: left; } .foot > div:first-child { max-width: none; } }
    </x-slot:style>
    <header class="row head">
        <div class="brand">
            <h1>{{ $c['company_name'] ?: 'Nama perusahaan' }}</h1>
            @foreach (['company_tagline', 'company_address'] as $key)@if ($c[$key])<p class="muted">{{ $c[$key] }}</p>@endif @endforeach
            @if ($contact = implode(' · ', array_filter([$c['company_phone'], $c['company_email']])))<p class="muted">{{ $contact }}</p>@endif
            @if ($c['company_npwp'])<p class="muted">NPWP: {{ $c['company_npwp'] }}</p>@endif
        </div>
        <div class="doc"><h2>FAKTUR</h2><p><b>{{ $number }}</b></p></div>
    </header>
    <section class="row" style="margin-top: 18px">
        <div><p class="label">Ditagihkan kepada</p><p style="font-size: 15px"><b>{{ $project->client ?: 'Pelanggan' }}</b></p><p class="muted">{{ $project->name }}</p></div>
        <dl class="facts" style="margin: 0">
            <dt>Tanggal faktur</dt><dd>{{ tanggal(now()) }}</dd>
            <dt>Nomor PO / penawaran</dt><dd>{{ $project->po_no }}</dd>
            <dt>Tanggal penawaran</dt><dd>{{ tanggal($project->letter_date) }}</dd>
            <dt>Nomor registrasi</dt><dd>{{ $project->reg_no }}</dd>
        </dl>
    </section>
    <table class="items">
        <thead><tr><th>No</th><th>Deskripsi</th><th class="r">Jumlah</th><th class="r">Harga satuan</th><th class="r">Total</th></tr></thead>
        <tbody><tr><td>1</td><td><b>Jasa {{ $project->name }}</b><br><span class="muted">Sesuai penawaran {{ $project->po_no }}</span></td><td class="r">1</td><td class="r">{{ rupiah($project->value) }}</td><td class="r">{{ rupiah($project->value) }}</td></tr></tbody>
    </table>
    <table class="sum">
        <tr><td>Subtotal</td><td class="r">{{ rupiah($project->value) }}</td></tr>
        @if ($c['tax_percent'] > 0)<tr><td>PPN {{ jumlah($c['tax_percent']) }}%</td><td class="r">{{ rupiah($tax) }}</td></tr>@endif
        <tr class="grand"><td>Total tagihan</td><td class="r">{{ rupiah($total) }}</td></tr>
    </table>
    <p class="words">Terbilang: <b>{{ terbilang($total) }}</b></p>
    <section class="row foot">
        <div>
            <p class="label">Pembayaran</p>
            @if ($c['bank_name'] || $c['bank_account'])
                <p><b>{{ implode(' · ', array_filter([$c['bank_name'], $c['bank_account']])) }}</b></p>
                @if ($c['bank_holder'])<p>a.n. {{ $c['bank_holder'] }}</p>@endif
            @else<p>Hubungi kami untuk instruksi pembayaran.</p>@endif
            <p class="label" style="margin-top: 10px">Ketentuan</p><p>{{ $c['payment_terms'] }}</p>
        </div>
        <div class="sign">Hormat kami,<b>{{ $c['company_name'] ?: 'Nama perusahaan' }}</b><span class="muted">Bagian Keuangan</span></div>
    </section>
</x-print>
