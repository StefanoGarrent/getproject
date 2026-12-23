@props(['kasbon'])
@if ($kasbon->over > 0)<span class="badge bg-red-50 text-red-800">Lebih {{ rupiah($kasbon->over) }}</span>
@elseif ($kasbon->remaining > 0)<span class="badge bg-amber-50 text-amber-800">Sisa {{ rupiah($kasbon->remaining) }}</span>
@else<span class="badge bg-green-50 text-green-800">Lunas</span>@endif
