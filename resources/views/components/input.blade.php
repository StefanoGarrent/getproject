@props(['name', 'label', 'value' => null, 'type' => 'text', 'hint' => null, 'required' => false, 'span' => false])
<x-field :$name :$label :$hint :$required :class="$span ? 'sm:col-span-2' : ''">
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="3" class="input" {{ $attributes }}>{{ old($name, $value) }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" class="input" @required($required)
               @if ($type !== 'password') value="{{ old($name, $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : $value) }}" @endif {{ $attributes }}>
    @endif
</x-field>
