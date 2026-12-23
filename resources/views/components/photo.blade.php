@props(['record', 'type'])
<x-field name="photo" label="Foto bukti" hint="JPG, PNG, WEBP, atau GIF, maksimal 5 MB.{{ $record->photo_path ? ' Kosongkan jika fotonya tetap.' : '' }}" class="sm:col-span-2">
    @if ($record->photo_path)
        <a href="{{ route('photo', [$type, $record->id]) }}" target="_blank" class="link mb-2 inline-block text-sm">Lihat foto tersimpan</a>
    @endif
    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp,image/gif" class="input">
</x-field>
