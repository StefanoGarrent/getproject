<x-layout title="Pengaturan Perusahaan">
    <p class="mb-5 text-sm text-slate-600">Dipakai pada kop faktur dan laporan cetak.</p>
    <x-form :action="route('settings')" method="PUT" :back="route('dashboard')">
        <x-input name="company_name" label="Nama perusahaan" :value="$company['company_name']" required maxlength="200" />
        <x-input name="company_tagline" label="Tagline" :value="$company['company_tagline']" maxlength="200" />
        <x-input name="company_address" label="Alamat" type="textarea" :value="$company['company_address']" span maxlength="500" />
        <x-input name="company_phone" label="Telepon" :value="$company['company_phone']" maxlength="50" />
        <x-input name="company_email" label="Email" type="email" :value="$company['company_email']" maxlength="200" />
        <x-input name="company_npwp" label="NPWP" :value="$company['company_npwp']" maxlength="50" />
        <x-input name="tax_percent" label="PPN (%)" type="number" step="0.01" min="0" max="100" :value="$company['tax_percent']" hint="Isi 0 jika faktur tanpa PPN." />
        <x-input name="bank_name" label="Nama bank" :value="$company['bank_name']" maxlength="100" />
        <x-input name="bank_account" label="Nomor rekening" :value="$company['bank_account']" maxlength="50" />
        <x-input name="bank_holder" label="Atas nama rekening" :value="$company['bank_holder']" span maxlength="200" />
        <x-input name="payment_terms" label="Ketentuan pembayaran" type="textarea" :value="$company['payment_terms']" span maxlength="500" />
    </x-form>
</x-layout>
