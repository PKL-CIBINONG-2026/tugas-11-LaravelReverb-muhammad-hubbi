<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Akses chat dibatasi</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-lg items-center px-4 py-10 sm:px-6">
        <section class="w-full rounded-xl border border-slate-200 bg-white p-6 shadow-sm">
            <h1 class="text-xl font-semibold">Chat tidak dapat digunakan</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">Nomor telepon Anda sedang dibatasi, jadi Anda belum bisa mengirim pesan.</p>
            <p class="mt-3 text-sm leading-6 text-slate-600">Jika ini keliru, silakan hubungi customer service melalui kanal resmi kami.</p>
            <a href="{{ route('chat') }}" class="mt-5 inline-flex text-sm font-medium text-slate-700 underline underline-offset-4 hover:text-slate-950">Kembali ke chat</a>
        </section>
    </main>
</body>
</html>
