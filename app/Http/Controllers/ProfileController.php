<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile', ['user' => $request->user()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate(['name' => 'required|string|max:200']));

        return back()->with('success', 'Profil diperbarui.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();
        $request->user()->endSessions($request->session()->getId());

        return back()->with('success', 'Password diganti. Perangkat lain sudah dikeluarkan.');
    }
}
