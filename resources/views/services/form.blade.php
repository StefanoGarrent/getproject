<x-layout :title="$service->exists ? 'Edit jasa' : 'Catat jasa'">
    <x-form :action="$service->exists ? route('services.update', $service->id) : route('services.store')" :method="$service->exists ? 'PUT' : 'POST'" :back="route('services.index')">
        <x-field name="project_id" label="Project" required>
            <select id="project_id" name="project_id" class="input" required><option value="">Pilih project</option>
                @foreach ($projects as $p)<option value="{{ $p->id }}" @selected((string) old('project_id', $service->project_id) === (string) $p->id)>{{ $p->label() }}</option>@endforeach
            </select>
        </x-field>
        <x-input name="date" label="Tanggal" type="date" :value="$service->date" required />
        <x-input name="service" label="Nama jasa" :value="$service->service" required maxlength="200" />
        <x-input name="vendor" label="Vendor / penerima" :value="$service->vendor" maxlength="200" />
        <x-money name="amount" label="Nilai (Rp)" :value="$service->amount" required min="1" />
        <x-field name="status" label="Status bayar" required>
            <select id="status" name="status" class="input">
                @foreach (\App\Models\Service::STATUSES as $key => $label)<option value="{{ $key }}" @selected(old('status', $service->status) === $key)>{{ $label }}</option>@endforeach
            </select>
        </x-field>
        <x-input name="notes" label="Catatan" type="textarea" :value="$service->notes" span maxlength="2000" />
    </x-form>
</x-layout>
