<x-layout :title="$project->exists ? 'Edit project' : 'Daftarkan project'">
    @if ($technicians->isEmpty())
        <p class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">Belum ada akun teknisi yang aktif. <a class="link" href="{{ route('users.create') }}">Tambah akun</a> dulu untuk bisa menunjuk penanggung jawab.</p>
    @endif
    <x-form :action="$project->exists ? route('projects.update', $project->id) : route('projects.store')" :method="$project->exists ? 'PUT' : 'POST'" :back="$project->exists ? route('projects.show', $project->id) : route('projects.index')">
        <x-input name="name" label="Nama project" :value="$project->name" required span maxlength="200" />
        <x-input name="reg_no" label="Nomor registrasi" :value="$project->reg_no" maxlength="100" hint="Kosongkan untuk nomor otomatis." />
        <x-input name="po_no" label="Nomor PO / penawaran" :value="$project->po_no" required maxlength="100" />
        <x-input name="client" label="Klien" :value="$project->client" maxlength="200" />
        <x-money name="value" label="Nilai project (Rp)" :value="$project->value" />
        <x-field name="pic_user_id" label="Penanggung jawab" required>
            <select id="pic_user_id" name="pic_user_id" class="input" required>
                <option value="">Pilih akun teknisi</option>
                @foreach ($technicians as $t)<option value="{{ $t->id }}" @selected((string) old('pic_user_id', $project->pic_user_id) === (string) $t->id)>{{ $t->name }} ({{ $t->username }})</option>@endforeach
            </select>
        </x-field>
        <x-money name="kasbon_limit" label="Batas kas bon (Rp)" :value="$project->kasbon_limit ?: null" hint="Total kas bon yang boleh diajukan. Kosong berarti tanpa batas." />
        @error('confirm_reassign')
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 sm:col-span-2" role="alert">
                <p>{{ $message }}</p>
                <label class="mt-3 flex items-center gap-2 font-medium"><input type="checkbox" name="confirm_reassign" value="1"> Tetap ganti penanggung jawab</label>
            </div>
        @enderror
        <x-input name="letter_date" label="Tanggal penawaran" type="date" :value="$project->letter_date" />
        <x-input name="start_date" label="Tanggal mulai" type="date" :value="$project->start_date" />
        <x-input name="notes" label="Catatan" type="textarea" :value="$project->notes" span maxlength="2000" hint="Hanya terlihat oleh manager." />
    </x-form>
</x-layout>
