<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', ['users' => User::withCount('projects')->orderBy('role')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('users.form', ['user' => new User(['role' => User::TEKNISI, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        User::create($this->validated($request) + ['is_active' => true]);

        return redirect()->route('users.index')->with('success', 'Akun ditambahkan.');
    }

    public function edit(int $id): View
    {
        return view('users.form', ['user' => User::findOrFail($id)]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        DB::transaction(function () use ($request, $id) {
            $user = User::lockForUpdate()->findOrFail($id);
            $data = $this->validated($request, $user);
            $data['is_active'] = $request->boolean('is_active');
            $changesRole = $data['role'] !== $user->role;
            $deactivates = $user->is_active && ! $data['is_active'];

            if ($user->is($request->user()) && ($changesRole || $deactivates)) {
                throw ValidationException::withMessages(['role' => 'Role dan status akun sendiri tidak bisa diubah.']);
            }

            if (($changesRole || $deactivates) && $user->projects()->exists()) {
                throw ValidationException::withMessages([
                    'role' => 'Akun ini masih menjadi penanggung jawab project. Alihkan projectnya dulu.',
                ]);
            }

            $changesPassword = filled($data['password'] ?? null);
            if (! $changesPassword) {
                unset($data['password']);
            }

            $user->update($data);

            if ($changesPassword || $changesRole || $deactivates) {
                $isSelf = $user->is($request->user());
                $user->endSessions($isSelf ? $request->session()->getId() : null);
            }
        });

        return redirect()->route('users.index')->with('success', 'Akun diperbarui.');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        if ($user->is($request->user())) {
            return back()->with('error', 'Akun sendiri tidak bisa dihapus.');
        }

        if ($user->hasRecords()) {
            return back()->with('error', 'Akun ini sudah punya catatan, jadi tidak bisa dihapus. Nonaktifkan saja lewat Edit.');
        }

        $user->endSessions();
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Akun dihapus.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'username' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]{3,50}$/', Rule::unique('users')->ignore($user)],
            'name' => 'required|string|max:200',
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
        ], ['username.regex' => 'Username 3-50 karakter: huruf, angka, titik, garis bawah, atau strip.']);
    }
}
