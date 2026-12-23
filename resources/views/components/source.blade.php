@props(['record', 'projects', 'kasbons'])
@php $manager = auth()->user()->isManager(); @endphp
<div class="contents" x-data="{
    project: @js((string) old('project_id', $record->project_id)),
    kasbon: @js((string) old('kasbon_id', $record->kasbon_id)),
    all: @js($kasbons),
    get choices() { return this.all.filter(k => String(k.project_id) === this.project) },
}">
    <x-field name="project_id" label="Project" :required="true">
        <select id="project_id" name="project_id" class="input" required x-model="project" @change="kasbon = choices.length === 1 && {{ $manager ? 'false' : 'true' }} ? String(choices[0].id) : ''">
            <option value="">Pilih project</option>
            @foreach ($projects as $p)<option value="{{ $p->id }}">{{ $p->label() }}</option>@endforeach
        </select>
    </x-field>
    <x-field name="kasbon_id" label="Dari kas bon" :required="! $manager" :hint="$manager ? 'Kosongkan jika dibayar langsung oleh kantor.' : null">
        <select id="kasbon_id" name="kasbon_id" class="input" @required(! $manager) @change="kasbon = $event.target.value">
            <option value="">{{ $manager ? 'Tanpa kas bon' : 'Pilih kas bon' }}</option>
            <template x-for="k in choices" :key="k.id"><option :value="k.id" :selected="String(k.id) === kasbon" x-text="k.label"></option></template>
        </select>
        @unless ($manager)
            <p class="mt-1 text-xs text-slate-500" x-show="project && !choices.length" x-cloak>Belum ada kas bon di project ini. <a class="link" :href="'{{ route('kasbons.create') }}?project_id=' + project">Ajukan kas bon</a></p>
        @endunless
    </x-field>
</div>
