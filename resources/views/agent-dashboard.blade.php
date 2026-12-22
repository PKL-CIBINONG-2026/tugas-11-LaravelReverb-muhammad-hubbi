<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Inbox CS</title>
    @vite(['resources/css/app.css', 'resources/js/agent.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        <header class="mb-6 flex items-center justify-between gap-4 border-b border-slate-200 pb-5">
            <h1 class="text-2xl font-semibold tracking-tight">Inbox CS</h1>
            <div class="flex items-center gap-3">
                <div class="relative">
                    <button id="notification-toggle" type="button" aria-label="Notifikasi" aria-expanded="false" class="relative rounded-lg border border-slate-300 bg-white p-2.5 hover:bg-slate-100">
                        <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                        <span id="notification-count" class="absolute -right-1 -top-1 hidden min-w-5 rounded-full bg-slate-900 px-1 text-center text-xs leading-5 text-white">0</span>
                    </button>
                    <div id="notification-panel" class="absolute right-0 z-10 mt-2 hidden w-72 rounded-lg border border-slate-200 bg-white p-3 shadow-lg">
                        <h2 class="mb-2 text-sm font-semibold">Notifikasi</h2>
                        <ul id="notification-list" class="max-h-64 space-y-1 overflow-y-auto text-sm text-slate-600"><li id="notification-empty" class="py-2 text-slate-500">Belum ada notifikasi.</li></ul>
                    </div>
                </div>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium hover:bg-slate-100">Keluar</button></form>
            </div>
        </header>
        <div class="grid gap-5 lg:grid-cols-[14rem_minmax(0,1fr)]">
            <aside class="rounded-xl border border-slate-200 bg-white p-3">
                <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-slate-400">Menu</p>
                <nav class="flex gap-1 lg:flex-col" aria-label="Navigasi dashboard">
                    <a href="{{ route('agent.inbox') }}" class="rounded-lg bg-slate-100 px-3 py-2.5 text-sm font-medium text-slate-900">Inbox</a>
                    <a href="{{ route('agent.auto-replies') }}" class="rounded-lg px-3 py-2.5 text-sm text-slate-500 hover:bg-slate-100">Auto-reply</a>
                    <a href="{{ route('agent.blocked-users') }}" class="rounded-lg px-3 py-2.5 text-sm text-slate-500 hover:bg-slate-100">User diblokir</a>
                </nav>
                <section class="mt-5 overflow-hidden rounded-lg border border-slate-200">
                <h2 class="border-b border-slate-200 px-3 py-3 text-sm font-semibold">Percakapan</h2>
                <ul id="conversation-list" class="max-h-[55vh] overflow-y-auto p-2">
                    @forelse ($conversations as $item)
                    <li>
                        <a data-conversation-uuid="{{ $item->uuid }}" class="block rounded-lg px-3 py-2.5 text-sm hover:bg-slate-100" href="{{ route('agent.conversation', $item->uuid) }}">
                            {{ $item->guestIdentity->guest_name }}
                        </a>
                    </li>
                    @empty
                    <p class="px-3 py-4 text-sm text-slate-500">Belum ada chat.</p>
                    @endforelse
                </ul>
                </section>
            </aside>
            <section class="flex h-[calc(100vh-9rem)] min-h-[32rem] min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                @if (isset($conversation))
                    <h2 class="border-b border-slate-200 px-5 py-4 text-lg font-semibold">Chat dengan {{ $conversation->guestIdentity->guest_name }} · {{ $conversation->guestIdentity->phone_number }}</h2>
                    <ol id="agent-messages" class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto p-5">
                        @foreach ($conversation->messages as $message)
                            @php($isGuest = $message->sender_type === 'guest')
                            @php($isBot = $message->sender_type === 'bot')
                            <li data-message-id="{{ $message->uuid }}" class="w-fit max-w-[85%] whitespace-pre-wrap break-words rounded-xl px-4 py-3 text-sm {{ $isGuest ? 'self-start bg-amber-100' : ($isBot ? 'self-end bg-violet-100 text-violet-900' : 'self-end bg-slate-100 text-slate-800') }}"><span class="mb-1 block text-xs text-slate-500">{{ $isGuest ? $conversation->guestIdentity->guest_name : ($isBot ? 'Bot' : 'CS') }}</span><span>{{ trim($message->body) }}</span>
                            </li>
                        @endforeach
                    </ol>
                    @if ($conversation->status === 'open')
                        @if ($isBlocked ?? false)
                            <p class="border-t border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">User ini diblokir. User tidak dapat mengirim pesan.</p>
                        @else
                        <div class="flex flex-wrap items-end gap-3 border-t border-slate-200 p-4 sm:p-5">
                            <form method="post" action="{{ route('agent.send', $conversation->uuid) }}" class="flex min-w-48 flex-1 items-end gap-3">
                                @csrf
                                <div class="min-w-0 flex-1">
                                    <label for="body" class="mb-1.5 block text-sm font-medium">Balas pesan</label>
                                    <input id="body" name="body" maxlength="2000" required placeholder="Balas pesan" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200">
                                </div>
                                <button class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-700">
                                    Kirim
                                </button>
                            </form>
                            <form method="post" action="{{ route('agent.close', $conversation->uuid) }}">
                                @csrf
                                <button class="rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm font-medium hover:bg-slate-100">Tutup chat</button>
                            </form>
                            @if ($conversation->guestIdentity->phone_number)
                                <form method="post" action="{{ route('agent.blocked-users.store', $conversation->uuid) }}">@csrf<button class="rounded-lg border border-red-300 px-3.5 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50">Blokir user</button></form>
                            @endif
                        </div>
                        @endif
                    @else<p class="border-t border-slate-200 px-5 py-4 text-sm text-slate-500">Percakapan sudah ditutup.</p>@endif
                    <script>window.chatConversation = @json($conversation->uuid);</script>
                @else
                    <p class="flex flex-1 items-center justify-center p-6 text-sm text-slate-500">Pilih chat dari daftar.</p>
                @endif
            </section>
        </div>
    </main>
</body>
</html>
