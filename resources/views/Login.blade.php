<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Agent CS</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-slate-50 px-4 py-10 text-slate-900 antialiased">
<main class="mx-auto mt-12 max-w-sm rounded-lg border border-slate-200 bg-white p-6">
    <h1 class="mb-1 text-xl font-semibold">Login Agent CS</h1>
    <p class="mb-6 text-sm text-slate-500">Masuk ke dashboard agen.</p>
    <form action="{{ route('login.post') }}" method="post" class="flex flex-col gap-4">
        @csrf
        @error('email')
            <p class="rounded border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>
        @enderror
        <label class="flex flex-col gap-1.5 text-sm font-medium">Email
            <input class="rounded-md border border-slate-300 px-3 py-2 font-normal outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
        </label>
        <label class="flex flex-col gap-1.5 text-sm font-medium">Password
            <input class="rounded-md border border-slate-300 px-3 py-2 font-normal outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200" type="password" name="password" autocomplete="current-password" required>
        </label>
        <button class="mt-1 rounded-md bg-slate-900 px-3 py-2.5 text-sm font-medium text-white hover:bg-slate-700" type="submit">Masuk</button>
    </form>
</main>
</body>
</html>
