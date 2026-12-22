<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Auto-reply - Dashboard CS</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <header class="mb-6 flex items-center justify-between border-b border-slate-200 pb-5">
            <h1 class="text-2xl font-semibold tracking-tight">Dashboard CS</h1>
            <form method="post" action="{{ route('logout') }}">@csrf<button class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium hover:bg-slate-100">Keluar</button></form>
        </header>
        <div class="grid gap-5 lg:grid-cols-[14rem_minmax(0,1fr)]">
            <aside class="rounded-xl border border-slate-200 bg-white p-3">
                <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Menu</p>
                <nav class="flex gap-1 lg:flex-col" aria-label="Navigasi dashboard">
                    <a href="{{ route('agent.inbox') }}" class="rounded-lg px-3 py-2.5 text-sm hover:bg-slate-100">Inbox</a>
                    <a href="{{ route('agent.auto-replies') }}" aria-current="page" class="rounded-lg bg-slate-100 px-3 py-2.5 text-sm font-medium">Auto-reply</a>
                    <a href="{{ route('agent.blocked-users') }}" class="rounded-lg px-3 py-2.5 text-sm hover:bg-slate-100">User diblokir</a>
                </nav>
            </aside>
            <section class="space-y-5">
                <div>
                    <h2 class="text-xl font-semibold">Kelola auto-reply</h2>
                    <p class="mt-1 text-sm text-slate-600">Pisahkan keyword dengan koma atau baris baru.</p>
                </div>
                @if (session('status'))<p role="status" class="rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>@endif
                @if ($errors->any())<div role="alert" class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <div class="rounded-xl border border-slate-200 bg-white p-5">
                    <h3 class="mb-3 text-lg font-semibold">{{ $editingAutoReply ? 'Ubah auto-reply' : 'Tambah auto-reply' }}</h3>
                    <form method="post" action="{{ $editingAutoReply ? route('agent.auto-replies.update', $editingAutoReply) : route('agent.auto-replies.store') }}" class="grid gap-3 sm:grid-cols-2">@csrf
                        @if ($editingAutoReply) @method('PUT') @endif
                        <label class="grid gap-1 text-sm font-medium sm:col-span-2">Jawaban<textarea name="response" maxlength="5000" rows="3" required class="rounded-lg border border-slate-300 px-3 py-2 font-normal">{{ old('response', $editingAutoReply?->response) }}</textarea></label>
                        <label class="grid gap-1 text-sm font-medium">Keyword<textarea name="keywords" maxlength="2000" rows="2" required placeholder="halo, bantuan" class="rounded-lg border border-slate-300 px-3 py-2 font-normal">{{ old('keywords', $editingAutoReply?->keywords->pluck('keyword')->implode(', ')) }}</textarea></label>
                        <div class="grid content-start gap-3"><label class="grid gap-1 text-sm font-medium">Prioritas<input type="number" name="priority" min="0" max="1000000" value="{{ old('priority', $editingAutoReply?->priority ?? 0) }}" required class="rounded-lg border border-slate-300 px-3 py-2 font-normal"></label><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $editingAutoReply?->is_active ?? true))> Aktif</label></div>
                        <div class="flex gap-3 sm:col-span-2"><button class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-700">{{ $editingAutoReply ? 'Simpan perubahan' : 'Tambah auto-reply' }}</button>@if ($editingAutoReply)<a href="{{ route('agent.auto-replies') }}" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-medium hover:bg-slate-100">Batal</a>@endif</div>
                    </form>
                </div>
                <div class="space-y-3">
                    @forelse ($autoReplies as $autoReply)
                        <article class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-5">
                            <div class="min-w-0"><p class="font-medium">{{ $autoReply->response }}</p><p class="mt-1 text-sm text-slate-500">Keyword: {{ $autoReply->keywords->pluck('keyword')->implode(', ') }} · Prioritas {{ $autoReply->priority }} · {{ $autoReply->is_active ? 'Aktif' : 'Nonaktif' }}</p></div>
                            <div class="flex shrink-0 gap-2"><a href="{{ route('agent.auto-replies', ['edit' => $autoReply->id]) }}" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-medium hover:bg-slate-100">Ubah</a><form method="post" action="{{ route('agent.auto-replies.destroy', $autoReply) }}" onsubmit="return confirm('Hapus auto-reply ini?')">@csrf @method('DELETE')<button class="rounded-lg border border-red-300 px-3.5 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Hapus</button></form></div>
                        </article>
                    @empty
                        <p class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">Belum ada auto-reply.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </main>
</body>
</html>
