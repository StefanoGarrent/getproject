@props(['name', 'label', 'value' => null, 'hint' => null, 'required' => false, 'min' => 0])
<x-field :$name :$label :$hint :$required>
    <div x-data="{ v: @js((string) old($name, $value ?? '')) }">
        <input id="{{ $name }}" name="{{ $name }}" type="number" inputmode="numeric" step="1" min="{{ $min }}" class="input" x-model="v" @required($required) {{ $attributes }}>
        <p class="mt-1 text-xs text-slate-500 tabular-nums" x-show="v > 999" x-cloak x-text="'Rp ' + Number(v).toLocaleString('id-ID')"></p>
    </div>
</x-field>
