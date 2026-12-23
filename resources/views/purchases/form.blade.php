<x-layout :title="$purchase->exists ? 'Edit pembelian' : 'Catat pembelian'">
    <x-form :action="$purchase->exists ? route('purchases.update', $purchase->id) : route('purchases.store')" :method="$purchase->exists ? 'PUT' : 'POST'" :back="route('purchases.index')">
        <x-source :record="$purchase" :$projects :$kasbons />
        <x-input name="date" label="Tanggal" type="date" :value="$purchase->date" required />
        <x-input name="item" label="Nama barang" :value="$purchase->item" required maxlength="200" />
        <x-input name="qty" label="Jumlah barang" type="number" step="0.01" min="0.01" :value="$purchase->qty ? (float) $purchase->qty : null" required />
        <x-money name="unit_price" label="Harga satuan (Rp)" :value="$purchase->unit_price" required />
        <x-input name="supplier" label="Supplier" :value="$purchase->supplier" span maxlength="200" />
        <x-photo :record="$purchase" type="pembelian" />
        <x-input name="notes" label="Catatan" type="textarea" :value="$purchase->notes" span maxlength="2000" />
    </x-form>
</x-layout>
