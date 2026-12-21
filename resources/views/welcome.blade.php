<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Chat Panti Asuhan Sukaasih</title>
    @vite(['resources/css/app.css', 'resources/js/chat.js'])
</head>
<body class="min-h-screen bg-amber-50 p-4 text-slate-900 sm:p-8">
    <main class="mx-auto max-w-3xl">
        <h1 class="mb-6 text-3xl font-bold">Panti Asuhan Sukaasih</h1>
        <section id="chat" class="overflow-hidden rounded-2xl border border-amber-200 bg-white shadow-lg" aria-live="polite">
            <header class="bg-amber-700 p-5 text-white"><h2 class="text-xl font-semibold">Layanan Chat</h2><p id="connection" class="text-sm">Menghubungkan…</p></header>
            <div id="registration" class="p-5">
                <label for="guest-name" class="mb-2 block font-medium">Nama Anda</label>
                <div class="flex gap-2"><input id="guest-name" maxlength="100" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2" autocomplete="name"><button id="start-chat" class="rounded-lg bg-amber-700 px-4 py-2 font-semibold text-white">Mulai chat</button></div>
            </div>
            <ol id="messages" class="hidden h-96 space-y-3 overflow-y-auto p-5"></ol>
            <form id="composer" class="hidden flex gap-2 border-t p-4"><label for="message-body" class="sr-only">Pesan</label><input id="message-body" maxlength="2000" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-3 py-2" placeholder="Tulis pesan…"><button class="rounded-lg bg-amber-700 px-4 py-2 font-semibold text-white">Kirim</button></form>
            <div id="closed" class="hidden border-t p-5"><p>Percakapan telah ditutup.</p><button id="new-chat" class="mt-3 rounded-lg bg-amber-700 px-4 py-2 text-white">Mulai percakapan baru</button></div>
        </section>
    </main>
</body>
</html>
