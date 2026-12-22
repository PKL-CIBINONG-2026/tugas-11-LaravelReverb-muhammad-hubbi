<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Chat CS</title>
    @vite(['resources/css/app.css', 'resources/js/chat.js'])
</head>

<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-3xl flex-col px-4 py-8 sm:px-6 sm:py-12">
        <h1 class="mb-6 text-2xl font-semibold tracking-tight">Chat Customer Service</h1>
        <section
            class="flex h-[70vh] min-h-[32rem] flex-col overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <header class="border-b border-slate-200 px-5 py-4 sm:px-6">
                <h2 class="text-lg font-semibold">Chat dengan CS</h2>
                <p id="connection" class="mt-1 text-sm text-slate-500">Realtime dengan Reverb</p>
            </header>
            @if (!$conversation)
                <form method="post" action="{{ route('chat.start') }}"
                    class="flex flex-1 flex-col justify-center gap-3 p-5 sm:p-6">@csrf
                    @error('name')
                        <p id="name-error" class="text-sm font-medium text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                    <label for="name" class="text-sm font-medium">Nama Anda</label>
                    <input id="name" name="name" maxlength="100" required placeholder="Nama Anda"
                        value="{{ old('name') }}"
                        @error('name')
                            aria-invalid="true"
                            aria-describedby="name-error"
                        @enderror
                        class="w-full rounded-lg border px-3 py-2.5 text-sm outline-none focus:ring-2 {{ $errors->has('name') ? 'border-red-500 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-slate-500 focus:ring-slate-200' }}">

                    @error('phone_number')
                        <p id="phone-number-error" class="text-sm font-medium text-red-700" role="alert">
                            {{ $message }}
                        </p>
                    @enderror

                    <label for="phone_number" class="text-sm font-medium">Nomor telepon</label>

                    <input id="phone_number" name="phone_number" type="tel" inputmode="tel" maxlength="16" required
                        placeholder="81234567890" value="{{ old('phone_number') }}"
                        @error('phone_number')
                            aria-invalid="true"
                            aria-describedby="phone-number-error"
                        @enderror
                        class="w-full rounded-lg border px-3 py-2.5 text-sm outline-none focus:ring-2 {{ $errors->has('phone_number') ? 'border-red-500 focus:border-red-500 focus:ring-red-100' : 'border-slate-300 focus:border-slate-500 focus:ring-slate-200' }}">

                    <p id="phone-number-error"
                        class="{{ $errors->has('phone_number') ? '' : 'hidden' }} text-sm font-medium text-red-700"
                        role="alert">
                        @error('phone_number')
                            {{ $message }}
                        @enderror
                    </p>
                    <button
                        class="self-start rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-700">Mulai
                        chat</button>
                </form>
            @else
                <ol id="messages" class="flex min-h-0 flex-1 flex-col gap-3 overflow-y-auto p-5 sm:p-6">
                    @foreach ($conversation->messages as $message)
                        @php($isBot = $message->sender_type === 'bot')
                        <li data-message-id="{{ $message->uuid }}"
                            class="w-fit max-w-[85%] break-words rounded-xl px-4 py-3 text-sm {{ $message->sender_type === 'guest' ? 'self-end bg-amber-100' : ($isBot ? 'self-start bg-slate-100 text-slate-800' : 'self-start bg-slate-100') }}">
                            @if ($isBot)
                                <span class="mb-1 block text-xs text-slate-500">Bot</span>
                            @endif
                            <span class="whitespace-pre-wrap">{{ trim($message->body) }}</span>
                        </li>
                    @endforeach
                </ol>
                @if ($isBlocked)
                    <div class="border-t border-slate-200 bg-slate-50 px-5 py-4">
                        <p class="text-sm font-medium text-slate-800">Chat ini tidak dapat digunakan.</p>
                        <p class="mt-1 text-sm text-slate-600">Nomor telepon Anda sedang dibatasi, jadi pesan tidak dapat dikirim.</p>
                    </div>
                @else
                    <form method="post" action="{{ route('chat.send') }}"
                        class="flex flex-wrap items-end gap-3 border-t border-slate-200 p-4 sm:p-5">@csrf<input
                            type="hidden" name="conversation" value="{{ $conversation->uuid }}">
                        <div class="min-w-[12rem] flex-1"><label for="body"
                                class="mb-1.5 block text-sm font-medium">Pesan</label><input id="body" name="body"
                                maxlength="2000" required placeholder="Tulis pesan…"
                                class="w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200">
                        </div><button
                            class="rounded-lg bg-slate-900 px-4 py-2.5 text-sm font-medium text-white hover:bg-slate-700">Kirim</button>
                    </form>
                @endif
                <script>
                    window.chatConversation = @json($conversation->uuid);
                    window.chatIsBlocked = @json($isBlocked);
                </script>
            @endif
        </section>
    </main>
</body>

</html>
