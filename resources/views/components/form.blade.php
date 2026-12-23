@props(['action', 'method' => 'POST', 'back', 'submit' => 'Simpan'])
<form method="post" action="{{ $action }}" enctype="multipart/form-data" {{ $attributes->class('card max-w-3xl p-5') }}>
    @csrf
    @if ($method !== 'POST') @method($method) @endif
    @if ($errors->any())
        <p role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">Belum tersimpan. Periksa isian yang ditandai.</p>
    @endif
    <div class="grid gap-5 sm:grid-cols-2">{{ $slot }}</div>
    <div class="mt-6 flex gap-2">
        <button class="btn btn-primary">{{ $submit }}</button>
        <a href="{{ $back }}" class="btn">Batal</a>
    </div>
</form>
