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
    <aside class="fixed inset-y-0 left-0 z-30 hidden w-60 flex-col border-r border-slate-200 bg-white px-4 py-6 md:flex">
        <h1 class="mb-8 px-3.5 text-xl font-bold tracking-tight">Dashboard CS</h1>
        <nav class="grid gap-2" aria-label="Navigasi dashboard">
            <a href="{{ route('agent.inbox') }}" aria-current="page" class="flex h-11 items-center rounded-lg bg-slate-900 px-3.5 text-base font-semibold text-white">Inbox</a>
            <a href="{{ route('agent.auto-replies') }}" class="flex h-11 items-center rounded-lg px-3.5 text-base text-slate-600 hover:bg-slate-100">Auto-reply</a>
            <a href="{{ route('agent.blocked-users') }}" class="flex h-11 items-center rounded-lg px-3.5 text-base text-slate-600 hover:bg-slate-100">User diblokir</a>
        </nav>
        <form class="mt-auto pt-6" method="post" action="{{ route('logout') }}">@csrf<button class="h-11 w-full rounded-lg border border-slate-300 bg-white text-sm font-semibold hover:bg-slate-100">Keluar</button></form>
    </aside>
    <main class="min-h-screen px-5 py-6 md:ml-60 md:px-10 md:py-8">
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
            </div>
        </header>
        <div class="grid gap-5 lg:grid-cols-[14rem_minmax(0,1fr)]">
            <aside class="rounded-xl border border-slate-200 bg-white p-3">
                <h2 class="border-b border-slate-200 px-3 py-3 text-sm font-semibold">Percakapan</h2>
                <ul id="conversation-list" class="max-h-[55vh] overflow-y-auto p-2">
                    @forelse ($conversations as $item)
                        <li><a data-conversation-uuid="{{ $item->uuid }}" class="block rounded-lg px-3 py-2.5 text-sm hover:bg-slate-100" href="{{ route('agent.conversation', $item->uuid) }}">{{ $item->guestIdentity->guest_name }}</a></li>
                    @empty
                        <li id="conversation-empty" class="px-3 py-4 text-sm text-slate-500">Belum ada chat.</li>
                    @endforelse
                </ul>
            </aside>
            <section class="flex h-[calc(100vh-9rem)] min-h-[32rem] min-w-0 flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                @if (isset($conversation))
                    <h2 class="border-b border-slate-200 px-5 py-4 text-lg font-semibold">Chat dengan {{ $conversation->guestIdentity->guest_name }} · {{ $conversation->guestIdentity->phone_number }}</h2>
                    @if (session('status'))<p role="status" class="border-b border-emerald-200 bg-emerald-50 px-5 py-3 text-sm text-emerald-800">{{ session('status') }}</p>@endif
                    <ol id="agent-messages" class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto p-5">
                        @foreach ($conversation->messages as $message)
                            @php($isGuest = $message->sender_type === 'guest')
                            @php($isBot = $message->sender_type === 'bot')
                            <li data-message-id="{{ $message->uuid }}" class="w-fit max-w-[85%] whitespace-pre-wrap break-words rounded-xl px-4 py-3 text-sm {{ $isGuest ? 'self-start bg-amber-100' : ($isBot ? 'self-end bg-violet-100 text-violet-900' : 'self-end bg-slate-100 text-slate-800') }}"><span class="mb-1 block text-xs text-slate-500">{{ $isGuest ? $conversation->guestIdentity->guest_name : ($isBot ? 'Bot' : 'CS') }}</span><span>{{ trim($message->body) }}</span></li>
                        @endforeach
                    </ol>
                    @if ($conversation->status === 'open')
                        @if ($isBlocked ?? false)
                            <p class="border-t border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">User ini diblokir. User tidak dapat mengirim pesan.</p>
                        @else
                        @if ($errors->any())<div role="alert" class="border-b border-red-200 bg-red-50 px-5 py-3 text-sm text-red-800">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
                        <div class="flex flex-wrap items-end gap-3 border-t border-slate-200 p-4 sm:p-5">
                            <form method="post" action="{{ route('agent.send', $conversation->uuid) }}" class="flex min-w-48 flex-1 items-end gap-3">
                                @csrf
                                <div class="min-w-0 flex-1">
                                    <label for="body" class="mb-1.5 block text-sm font-medium">Balas pesan</label>
                                    <input id="body" name="body" maxlength="2000" required placeholder="Balas pesan" class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200">
                                </div>
                                <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-700">
                                    Kirim
                                </button>
                            </form>
                            <details class="relative">
                                <summary class="cursor-pointer list-none rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm font-medium hover:bg-slate-100">Jadwalkan pesan</summary>
                                <form method="post" action="{{ route('agent.schedule', $conversation->uuid) }}" class="absolute bottom-12 right-0 z-20 grid w-[min(21rem,calc(100vw-2rem))] gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-lg">
                                    @csrf
                                    <label class="grid gap-1 text-sm font-medium">Pesan<textarea name="body" maxlength="2000" required rows="3" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-normal focus:outline-none focus:ring-2 focus:ring-slate-200"></textarea></label>
                                    <fieldset class="grid grid-cols-3 gap-2"><legend class="mb-1 text-sm font-medium">Kirim dalam</legend><label class="grid gap-1 text-xs text-slate-600">Jam<input type="number" name="hours" min="0" max="8760" value="0" required class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm text-slate-900"></label><label class="grid gap-1 text-xs text-slate-600">Menit<input type="number" name="minutes" min="0" max="59" value="5" required class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm text-slate-900"></label><label class="grid gap-1 text-xs text-slate-600">Detik<input type="number" name="seconds" min="0" max="59" value="0" required class="w-full rounded-lg border border-slate-300 px-2 py-2 text-sm text-slate-900"></label></fieldset>
                                    <button class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Simpan jadwal</button>
                                </form>
                            </details>
                            <form method="post" action="{{ route('agent.close', $conversation->uuid) }}">
                                @csrf
                                <button class="rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm font-medium hover:bg-slate-100">Tutup chat</button>
                            </form>
                            @if ($conversation->guestIdentity->phone_number)
                                <form method="post" action="{{ route('agent.blocked-users.store', $conversation->uuid) }}">@csrf<button class="rounded-lg border border-red-300 px-3.5 py-2.5 text-sm font-medium text-red-700 hover:bg-red-50">Blokir user</button></form>
                            @endif
                        </div>
                        @if (($scheduledMessages ?? collect())->isNotEmpty())
                            <section class="border-t border-slate-200 bg-slate-50 px-4 py-3 sm:px-5" aria-label="Pesan terjadwal">
                                <h3 class="mb-2 text-sm font-semibold">Pesan terjadwal</h3>
                                <ul id="scheduled-message-list" class="grid gap-2">@foreach ($scheduledMessages as $scheduledMessage)<li data-scheduled-message-id="{{ $scheduledMessage->id }}" class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm"><div class="min-w-0"><p class="break-words">{{ $scheduledMessage->body }}</p><p class="text-xs text-slate-500">Terkirim dalam <span data-countdown data-send-at="{{ $scheduledMessage->send_at->toISOString() }}">{{ $scheduledMessage->send_at->diffForHumans() }}</span> · {{ $scheduledMessage->send_at->format('d/m/Y H:i:s') }}</p></div><form method="post" action="{{ route('agent.scheduled-messages.cancel', $scheduledMessage) }}" onsubmit="return confirm('Batalkan jadwal pesan ini?')">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Batalkan</button></form></li>@endforeach</ul>
                            </section>
                        @endif
                        @endif
                    @else<p class="border-t border-slate-200 px-5 py-4 text-sm text-slate-500">Percakapan sudah ditutup.</p>@endif
                    <script>window.chatConversation = @json($conversation->uuid); window.scheduledMessageCancelUrl = @json(route('agent.scheduled-messages.cancel', ['scheduledMessage' => '__ID__']));</script>
                @else
                    <p class="flex flex-1 items-center justify-center p-6 text-sm text-slate-500">Pilih chat dari daftar.</p>
                @endif
            </section>
        </div>
    </main>
</body>
</html>
