<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>User diblokir - Dashboard CS</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col border-r border-slate-200 bg-white px-4 py-6 md:flex">
        <h1 class="mb-8 px-3.5 text-xl font-bold tracking-tight">Dashboard CS</h1>
        <nav class="grid gap-2" aria-label="Navigasi dashboard">
            <a href="{{ route('agent.inbox') }}" class="flex h-11 items-center rounded-lg px-3.5 text-base text-slate-600 hover:bg-slate-100">Inbox</a>
            <a href="{{ route('agent.auto-replies') }}" class="flex h-11 items-center rounded-lg px-3.5 text-base text-slate-600 hover:bg-slate-100">Auto-reply</a>
            <a href="{{ route('agent.blocked-users') }}" aria-current="page" class="flex h-11 items-center rounded-lg bg-slate-900 px-3.5 text-base font-semibold text-white">User diblokir</a>
        </nav>
        <form class="mt-auto pt-6" method="post" action="{{ route('logout') }}">@csrf<button class="h-11 w-full rounded-lg border border-slate-300 bg-white text-sm font-semibold hover:bg-slate-100">Keluar</button></form>
    </aside>
    <main class="min-h-screen px-5 py-6 md:ml-60 md:px-10 md:py-12">
        <section class="mx-auto max-w-6xl space-y-3">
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
    </main>
</body>
</html>
