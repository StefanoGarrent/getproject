<x-layout :title="$expense->exists ? 'Edit operasional' : 'Catat operasional'">
    <x-form :action="$expense->exists ? route('expenses.update', $expense->id) : route('expenses.store')" :method="$expense->exists ? 'PUT' : 'POST'" :back="route('expenses.index')">
        <x-source :record="$expense" :$projects :$kasbons />
        <x-input name="date" label="Tanggal" type="date" :value="$expense->date" required />
        <x-field name="category" label="Kategori" required>
            <select id="category" name="category" class="input" required>
                @foreach (\App\Models\Expense::CATEGORIES as $c)<option @selected(old('category', $expense->category) === $c)>{{ $c }}</option>@endforeach
            </select>
        </x-field>
        <x-input name="description" label="Keterangan" :value="$expense->description" required span maxlength="500" placeholder="Contoh: bensin survei lokasi" />
        <x-money name="amount" label="Jumlah (Rp)" :value="$expense->amount" required min="1" />
    </x-form>
</x-layout>
