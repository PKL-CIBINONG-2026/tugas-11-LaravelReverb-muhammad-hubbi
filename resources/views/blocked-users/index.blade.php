<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User diblokir - Dashboard CS</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <header class="mb-6 flex items-center justify-between border-b border-slate-200 pb-5">
            <h1 class="text-2xl font-semibold tracking-tight">Dashboard CS</h1>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium">Keluar</button></form>
        </header>
        <div class="grid gap-5 lg:grid-cols-[14rem_minmax(0,1fr)]">
            <aside class="rounded-xl border border-slate-200 bg-white p-3">
                <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Menu</p>
                <nav class="flex gap-1 lg:flex-col" aria-label="Navigasi dashboard">
                    <a href="{{ route('agent.inbox') }}" class="rounded-lg px-3 py-2.5 text-sm hover:bg-slate-100">Inbox</a>
                    <a href="{{ route('agent.auto-replies') }}" class="rounded-lg px-3 py-2.5 text-sm hover:bg-slate-100">Auto-reply</a>
                    <a href="{{ route('agent.blocked-users') }}" aria-current="page" class="rounded-lg bg-slate-100 px-3 py-2.5 text-sm font-medium">User diblokir</a>
                </nav>
            </aside>
            <section class="space-y-3">
                <h2 class="text-xl font-semibold">Daftar user diblokir</h2>
                @forelse ($blockedUsers as $blockedUser)
                    <article class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5">
                        <div><p class="font-medium">{{ $blockedUser->guest_name }}</p><p class="text-sm text-slate-500">{{ $blockedUser->phone_number }}</p></div>
                        <form method="post" action="{{ route('agent.blocked-users.destroy', $blockedUser) }}">@csrf @method('DELETE')<button class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium hover:bg-slate-100">Unblock</button></form>
                    </article>
                @empty
                    <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Belum ada user yang diblokir.</p>
                @endforelse
            </section>
        </div>
    </main>
</body>
</html>
