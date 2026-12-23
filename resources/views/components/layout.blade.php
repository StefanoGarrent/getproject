@props(['title'])
@php
    $user = auth()->user();
    $menu = $user->isManager()
        ? ['dashboard' => 'Dashboard', 'projects.index' => 'Project', 'kasbons.index' => 'Kas Bon', 'purchases.index' => 'Pembelian', 'expenses.index' => 'Operasional', 'services.index' => 'Jasa', 'reports.index' => 'Laporan']
        : ['dashboard' => 'Dashboard', 'projects.index' => 'Project Saya', 'kasbons.index' => 'Kas Bon', 'purchases.index' => 'Pembelian', 'expenses.index' => 'Operasional'];
    $account = ['profile' => 'Profil'] + ($user->isManager() ? ['users.index' => 'Pengguna', 'settings' => 'Pengaturan Perusahaan'] : []);
    $isOn = fn (string $route) => request()->routeIs(str_contains($route, '.') ? Str::before($route, '.').'.*' : $route);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · GetProject</title>
    <link rel="icon" href="/logo.svg" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
<header class="sticky top-0 z-20 border-b border-slate-200 bg-white" x-data="{ open: false, account: false }" @keydown.escape="open = account = false">
    <div class="mx-auto flex h-14 max-w-7xl items-center gap-6 px-4">
        <a href="{{ route('dashboard') }}" class="flex shrink-0 items-center gap-2 font-semibold">
            <img src="/logo.svg" alt="" class="size-7">GetProject
        </a>
        <nav class="hidden h-full items-stretch gap-1 lg:flex" aria-label="Menu utama">
            @foreach ($menu as $route => $label)
                <a href="{{ route($route) }}" @if ($isOn($route)) aria-current="page" @endif
                   class="flex items-center border-b-2 px-3 text-sm {{ $isOn($route) ? 'border-blue-600 font-medium text-blue-700' : 'border-transparent text-slate-600 hover:text-slate-900' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <div class="relative ml-auto hidden lg:block" @click.outside="account = false">
            <button type="button" class="flex cursor-pointer items-center gap-2 rounded-lg px-3 py-1.5 text-sm hover:bg-slate-100" @click="account = !account" :aria-expanded="account">
                <span class="font-medium">{{ $user->name }}</span>
                <span class="text-slate-500">{{ \App\Models\User::ROLES[$user->role] }}</span>
                <svg class="size-4 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 8 5 5 5-5"/></svg>
            </button>
            <div x-show="account" x-cloak class="absolute right-0 mt-1 w-56 rounded-lg border border-slate-200 bg-white py-1 text-sm shadow-lg">
                @foreach ($account as $route => $label)
                    <a href="{{ route($route) }}" class="block px-4 py-2 hover:bg-slate-50">{{ $label }}</a>
                @endforeach
                <form method="post" action="{{ route('logout') }}">@csrf
                    <button class="block w-full cursor-pointer px-4 py-2 text-left hover:bg-slate-50">Keluar</button>
                </form>
            </div>
        </div>
        <button type="button" class="btn btn-sm ml-auto lg:hidden" @click="open = !open" :aria-expanded="open">Menu</button>
    </div>
    <nav x-show="open" x-cloak class="border-t border-slate-200 px-2 py-2 lg:hidden" aria-label="Menu utama">
        @foreach ($menu + $account as $route => $label)
            <a href="{{ route($route) }}" class="block rounded-lg px-3 py-2.5 text-sm {{ $isOn($route) ? 'bg-blue-50 font-medium text-blue-700' : 'text-slate-700' }}">{{ $label }}</a>
        @endforeach
        <form method="post" action="{{ route('logout') }}" class="mt-1 border-t border-slate-100 pt-1">@csrf
            <button class="block w-full cursor-pointer px-3 py-2.5 text-left text-sm text-slate-700">Keluar ({{ $user->name }})</button>
        </form>
    </nav>
</header>
<main class="mx-auto max-w-7xl px-4 py-6">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold">{{ $title }}</h1>
        @isset($actions)<div class="flex flex-wrap gap-2">{{ $actions }}</div>@endisset
    </div>
    @if (session('success'))
        <p role="status" class="mb-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p role="alert" class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</p>
    @endif
    {{ $slot }}
</main>
</body>
</html>
