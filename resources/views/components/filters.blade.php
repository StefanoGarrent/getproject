@props(['projects' => null, 'dates' => true])
@php $q = fn (string $key) => is_string(request()->query($key)) ? request()->query($key) : ''; @endphp
<form method="get" class="mb-4 flex flex-wrap items-end gap-3">
    <div class="w-full sm:w-56"><label class="label" for="q">Cari</label><input id="q" name="q" type="search" class="input" value="{{ $q('q') }}"></div>
    @if ($projects)
        <div class="w-full sm:w-60"><label class="label" for="f_project">Project</label>
            <select id="f_project" name="project_id" class="input">
                <option value="">Semua project</option>
                @foreach ($projects as $p)<option value="{{ $p->id }}" @selected($q('project_id') === (string) $p->id)>{{ $p->label() }}</option>@endforeach
            </select></div>
    @endif
    {{ $slot }}
    @if ($dates)
        <div class="grow sm:grow-0"><label class="label" for="from">Dari tanggal</label><input id="from" name="from" type="date" class="input" value="{{ $q('from') }}"></div>
        <div class="grow sm:grow-0"><label class="label" for="to">Sampai tanggal</label><input id="to" name="to" type="date" class="input" value="{{ $q('to') }}"></div>
    @endif
    <button class="btn">Terapkan</button>
    @if (request()->query())<a href="{{ url()->current() }}" class="link py-2 text-sm">Reset</a>@endif
</form>
