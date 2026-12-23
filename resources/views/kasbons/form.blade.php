@php
    $lockAmount = $used && ! auth()->user()->isManager();
    $info = $projects->mapWithKeys(fn ($p) => [$p->id => [
        'pic' => $p->pic->name,
        'left' => $p->kasbon_limit ? rupiah(max(0, $p->kasbon_limit - (int) $p->kasbons_sum_amount)) : null,
    ]]);
@endphp
<x-layout :title="$kasbon->exists ? 'Edit kas bon' : 'Ajukan kas bon'">
    <x-form :action="$kasbon->exists ? route('kasbons.update', $kasbon->id) : route('kasbons.store')" :method="$kasbon->exists ? 'PUT' : 'POST'" :back="$kasbon->exists ? route('kasbons.show', $kasbon->id) : route('kasbons.index')"
            x-data="{ project: {{ Js::from((string) old('project_id', $kasbon->project_id)) }}, info: {{ Js::from($info) }} }">
        <x-field name="project_id" label="Project" required :hint="$used ? 'Kas bon sudah dipakai, jadi projectnya tidak bisa diganti.' : null">
            <select id="project_id" name="project_id" class="input" required x-model="project">
                @unless ($used)<option value="">Pilih project</option>@endunless
                @foreach ($projects as $p)
                    @continue($used && $p->id !== $kasbon->project_id)
                    <option value="{{ $p->id }}">{{ $p->label() }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-500" x-show="info[project]" x-cloak>
                @unless ($kasbon->exists)Pemegang: <span x-text="info[project]?.pic"></span>.@endunless
                <span x-text="info[project]?.left ? 'Sisa batas: ' + info[project].left + '.' : 'Tanpa batas kas bon.'"></span>
            </p>
        </x-field>
        <x-input name="date" label="Tanggal" type="date" :value="$kasbon->date" required />
        <x-money name="amount" label="Jumlah (Rp)" :value="$kasbon->amount" required min="1" :readonly="$lockAmount" :hint="$lockAmount ? 'Kas bon sudah dipakai. Jumlahnya hanya bisa dikoreksi manager.' : null" />
        <x-photo :record="$kasbon" type="kasbon" />
        <x-input name="notes" label="Keperluan / catatan" type="textarea" :value="$kasbon->notes" span maxlength="2000" />
    </x-form>
</x-layout>
