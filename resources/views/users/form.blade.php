@php $self = $user->is(auth()->user()); @endphp
<x-layout :title="$user->exists ? 'Edit akun' : 'Tambah akun'">
    <x-form :action="$user->exists ? route('users.update', $user->id) : route('users.store')" :method="$user->exists ? 'PUT' : 'POST'" :back="route('users.index')">
        <x-input name="name" label="Nama" :value="$user->name" required maxlength="200" />
        <x-input name="username" label="Username" :value="$user->username" required maxlength="50" autocapitalize="none" autocomplete="off" />
        <x-field name="role" label="Role" required :hint="$self ? 'Role akun sendiri tidak bisa diubah.' : null">
            <select id="role" name="role" class="input">
                @foreach (\App\Models\User::ROLES as $key => $label)
                    @continue($self && $key !== $user->role)
                    <option value="{{ $key }}" @selected(old('role', $user->role) === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </x-field>
        <x-input name="password" label="Password" type="password" :required="! $user->exists" minlength="8" autocomplete="new-password"
                 :hint="$user->exists ? 'Kosongkan jika tidak diganti. Jika diganti, akun ini harus masuk lagi.' : 'Minimal 8 karakter.'" />
        @if ($self)
            <input type="hidden" name="is_active" value="1">
        @elseif ($user->exists)
            <label class="flex items-center gap-2 text-sm sm:col-span-2">
                <input type="checkbox" name="is_active" value="1" @checked(old('_token') ? old('is_active') : $user->is_active)> Akun aktif dan boleh masuk
            </label>
        @endif
    </x-form>
</x-layout>
