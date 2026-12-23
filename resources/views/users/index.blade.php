<x-layout title="Pengguna">
    <x-slot:actions><a href="{{ route('users.create') }}" class="btn btn-primary">Tambah akun</a></x-slot:actions>
    <div class="card table-wrap"><table class="table">
        <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th class="num">Project dipegang</th><th>Status</th><th></th></tr></thead>
        <tbody>
        @foreach ($users as $u)
            <tr>
                <td class="font-medium">{{ $u->name }}</td><td>{{ $u->username }}</td><td>{{ \App\Models\User::ROLES[$u->role] }}</td>
                <td class="num">{{ $u->role === 'teknisi' ? $u->projects_count : '-' }}</td>
                <td><span class="badge {{ $u->is_active ? 'bg-green-50 text-green-800' : 'bg-slate-100 text-slate-600' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="num"><a href="{{ route('users.edit', $u->id) }}" class="btn btn-sm">Edit</a>
                    @unless ($u->is(auth()->user()))<x-delete :action="route('users.destroy', $u->id)" confirm="Hapus akun {{ $u->name }}?" />@endunless</td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</x-layout>
