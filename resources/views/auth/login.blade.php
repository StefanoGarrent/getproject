<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · GetProject</title>
    <link rel="icon" href="/logo.svg" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-50 p-4 text-slate-900">
<main class="card w-full max-w-sm p-6">
    <img src="/logo.svg" alt="" class="size-11">
    <h1 class="mt-4 text-xl font-semibold">GetProject</h1>
    <p class="mt-1 mb-6 text-sm text-slate-500">Masuk untuk melanjutkan</p>
    <form method="post" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-input name="username" label="Username" required autocomplete="username" autocapitalize="none" autofocus />
        <x-input name="password" label="Password" type="password" required autocomplete="current-password" />
        <button class="btn btn-primary w-full">Masuk</button>
    </form>
</main>
</body>
</html>
