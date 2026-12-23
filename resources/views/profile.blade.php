<x-layout title="Profil">
    <div class="space-y-5">
        <x-form :action="route('profile')" method="PUT" :back="route('dashboard')" submit="Simpan nama">
            <x-input name="name" label="Nama" :value="$user->name" required maxlength="200" />
            <x-field name="username" label="Username" required hint="Username hanya bisa diganti oleh manager."><input id="username" class="input" value="{{ $user->username }}" readonly></x-field>
        </x-form>
        <x-form :action="route('profile.password')" method="PUT" :back="route('dashboard')" submit="Ganti password">
            <x-input name="current_password" label="Password lama" type="password" required span autocomplete="current-password" />
            <x-input name="password" label="Password baru" type="password" required minlength="8" autocomplete="new-password" hint="Minimal 8 karakter." />
            <x-input name="password_confirmation" label="Ulangi password baru" type="password" required minlength="8" autocomplete="new-password" />
        </x-form>
    </div>
</x-layout>
