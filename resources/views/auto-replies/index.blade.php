<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Auto-reply - Dashboard CS</title>
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <aside id="agent-sidebar" class="fixed inset-y-0 left-0 z-30 flex w-60 -translate-x-full flex-col border-r border-slate-200 bg-white px-4 py-6 transition-transform duration-200 md:translate-x-0">
        <h1 class="mb-8 px-3.5 text-xl font-bold tracking-tight">Dashboard CS</h1>
        <nav class="grid gap-2" aria-label="Navigasi dashboard">
            <a href="{{ route('agent.inbox') }}" class="flex h-11 items-center rounded-lg px-3.5 text-base text-slate-600 transition hover:bg-slate-100">Inbox</a>
            <a href="{{ route('agent.auto-replies') }}" aria-current="page" class="flex h-11 items-center rounded-lg bg-slate-900 px-3.5 text-base font-semibold text-white">Auto-reply</a>
            <a href="{{ route('agent.blocked-users') }}" class="flex h-11 items-center rounded-lg px-3.5 text-base text-slate-600 transition hover:bg-slate-100">User diblokir</a>
        </nav>
        <form class="mt-auto pt-6" method="post" action="{{ route('logout') }}">@csrf<button class="h-11 w-full rounded-lg border border-slate-300 bg-white text-sm font-semibold transition hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2">Keluar</button></form>
    </aside>

    <main class="min-h-screen px-5 py-6 md:ml-60 md:px-10 md:py-12">
        <div class="mx-auto max-w-6xl">
            <header class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-start gap-3">
                    <button id="sidebar-toggle" type="button" aria-label="Buka menu" aria-expanded="false" class="mt-1 flex h-10 w-10 items-center justify-center rounded-lg border border-slate-300 bg-white md:hidden">☰</button>
                    <div><h2 class="text-2xl font-bold tracking-tight sm:text-[28px]">Kelola auto-reply</h2><p class="mt-1 text-base text-slate-600">Balasan otomatis berdasarkan keyword dari tamu.</p></div>
                </div>
                <button type="button" data-open-panel class="inline-flex h-11 items-center justify-center rounded-lg bg-slate-900 px-5 text-sm font-semibold text-white transition hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2">+ Tambah auto-reply</button>
            </header>

            @if (session('status'))<p role="status" class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>@endif

            <section class="mt-7 flex flex-col gap-3 md:flex-row" aria-label="Cari dan filter auto-reply">
                <label class="sr-only" for="reply-search">Cari auto-reply</label>
                <input id="reply-search" type="search" placeholder="Cari keyword atau jawaban..." class="h-[46px] min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-4 text-sm outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200">
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filter status">
                    <button type="button" data-filter="all" class="h-11 rounded-lg border border-slate-900 bg-slate-900 px-4 text-sm font-semibold text-white">Semua <span data-count="all">{{ $autoReplies->count() }}</span></button>
                    <button type="button" data-filter="active" class="h-11 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700">Aktif <span data-count="active">{{ $autoReplies->filter(fn ($reply) => $reply->is_active)->count() }}</span></button>
                    <button type="button" data-filter="inactive" class="h-11 rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-700">Nonaktif <span data-count="inactive">{{ $autoReplies->reject(fn ($reply) => $reply->is_active)->count() }}</span></button>
                </div>
            </section>

            <section id="reply-list" class="mt-5 grid gap-5" aria-label="Daftar auto-reply">
                @forelse ($autoReplies as $autoReply)
                    <article data-reply-card data-status="{{ $autoReply->is_active ? 'active' : 'inactive' }}" data-search="{{ mb_strtolower($autoReply->response.' '.$autoReply->keywords->pluck('keyword')->implode(' ')) }}" class="flex flex-col justify-between gap-5 rounded-xl border border-slate-200 bg-white p-5 md:flex-row md:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap gap-[7px]">@foreach ($autoReply->keywords as $keyword)<span class="rounded-md bg-[#eef2f7] px-2.5 py-1 text-[13px] leading-[18px] text-slate-700">{{ $keyword->keyword }}</span>@endforeach</div>
                            <p class="mt-3.5 whitespace-pre-wrap break-words text-base leading-6 text-slate-700">{{ $autoReply->response }}</p>
                            <p class="mt-3.5 text-[13px] text-slate-500">Prioritas {{ $autoReply->priority }}</p>
                        </div>
                        <div class="flex shrink-0 flex-wrap items-center gap-3 md:gap-4">
                            <form method="post" action="{{ route('agent.auto-replies.update', $autoReply) }}" class="inline">@csrf @method('PUT')<input type="hidden" name="response" value="{{ $autoReply->response }}"><input type="hidden" name="keywords" value="{{ $autoReply->keywords->pluck('keyword')->implode(', ') }}"><input type="hidden" name="priority" value="{{ $autoReply->priority }}"><input type="hidden" name="is_active" value="{{ $autoReply->is_active ? '0' : '1' }}"><button type="submit" aria-label="{{ $autoReply->is_active ? 'Nonaktifkan' : 'Aktifkan' }} auto-reply" class="inline-flex h-[30px] items-center rounded-full px-3 text-[13px] font-semibold {{ $autoReply->is_active ? 'bg-green-100 text-green-800' : 'bg-slate-100 text-slate-600' }}">{{ $autoReply->is_active ? 'Aktif' : 'Nonaktif' }}</button></form>
                            <a href="{{ route('agent.auto-replies', ['edit' => $autoReply->id]) }}" data-edit-reply data-id="{{ $autoReply->id }}" data-response="{{ $autoReply->response }}" data-keywords="{{ $autoReply->keywords->pluck('keyword')->implode('|') }}" data-priority="{{ $autoReply->priority }}" data-active="{{ $autoReply->is_active ? '1' : '0' }}" class="inline-flex h-11 w-[76px] items-center justify-center rounded-lg border border-slate-300 bg-white text-sm font-semibold transition hover:bg-slate-100">Ubah</a>
                            <form method="post" action="{{ route('agent.auto-replies.destroy', $autoReply) }}" data-confirm-delete>@csrf @method('DELETE')<button type="submit" class="inline-flex h-11 w-[84px] items-center justify-center rounded-lg border border-red-200 bg-white text-sm font-semibold text-red-700 transition hover:bg-red-50">Hapus</button></form>
                        </div>
                    </article>
                @empty
                    <div id="empty-list" class="rounded-xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500">Belum ada auto-reply.</div>
                @endforelse
                <p id="no-results" class="hidden rounded-xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500">Tidak ada yang cocok.</p>
            </section>
        </div>
    </main>

    <div id="panel-overlay" class="fixed inset-0 z-40 hidden bg-slate-900/40" aria-hidden="true"></div>
    <aside id="reply-panel" class="fixed inset-y-0 right-0 z-50 flex w-full translate-x-full flex-col border-l border-slate-200 bg-white p-6 transition-transform duration-200 sm:w-[480px] sm:p-7" aria-labelledby="panel-title" aria-hidden="true">
        <div class="flex items-center justify-between border-b border-slate-200 pb-5"><h2 id="panel-title" class="text-[22px] font-bold">Tambah auto-reply</h2><button type="button" data-close-panel aria-label="Tutup panel" class="h-11 w-[50px] rounded-lg border border-slate-300 text-xl text-slate-600 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-400">×</button></div>
        <form id="reply-form" method="post" action="{{ $editingAutoReply ? route('agent.auto-replies.update', $editingAutoReply) : route('agent.auto-replies.store') }}" class="flex min-h-0 flex-1 flex-col">@csrf @if ($editingAutoReply) @method('PUT') @endif
            <div class="grid flex-1 content-start gap-6 overflow-y-auto py-6">
                <div>
                    <label for="keyword-entry" class="mb-2 block text-sm font-semibold">Keyword</label>
                    <div id="keyword-box" class="flex min-h-[50px] flex-wrap items-center gap-2 rounded-lg border border-slate-300 p-2 focus-within:border-slate-500 focus-within:ring-2 focus-within:ring-slate-200"><div id="keyword-chips" class="contents"></div><input id="keyword-entry" type="text" autocomplete="off" placeholder="Ketik lalu Enter" class="min-w-28 flex-1 border-0 bg-transparent p-1 text-sm outline-none"></div>
                    <input id="keyword-value" type="hidden" name="keywords" value="{{ old('keywords', $editingAutoReply?->keywords->pluck('keyword')->implode(', ')) }}">
                    <p class="mt-1.5 text-xs text-slate-500">Tekan Enter atau koma untuk menambahkan keyword.</p><p data-error="keywords" class="mt-1 hidden text-xs text-red-700">{{ $errors->first('keywords') }}</p>
                    @error('keywords')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror
                </div>
                <div><label for="response" class="mb-2 block text-sm font-semibold">Jawaban</label><textarea id="response" name="response" maxlength="5000" rows="5" required placeholder="Tulis balasan otomatis..." class="h-[135px] w-full resize-y rounded-lg border border-slate-300 px-3 py-2.5 text-sm outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200">{{ old('response', $editingAutoReply?->response) }}</textarea><p data-error="response" class="mt-1 hidden text-xs text-red-700">{{ $errors->first('response') }}</p>@error('response')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror</div>
                <div><label for="priority" class="mb-2 block text-sm font-semibold">Prioritas</label><input id="priority" type="number" name="priority" min="0" max="1000000" value="{{ old('priority', $editingAutoReply?->priority ?? 0) }}" required class="h-11 w-full rounded-lg border border-slate-300 px-3 text-sm outline-none focus:border-slate-500 focus:ring-2 focus:ring-slate-200"><p class="mt-1.5 text-xs text-slate-500">Angka lebih besar didahulukan.</p><p data-error="priority" class="mt-1 hidden text-xs text-red-700">{{ $errors->first('priority') }}</p>@error('priority')<p class="mt-1 text-xs text-red-700">{{ $message }}</p>@enderror</div>
                <label class="flex items-center gap-3 text-sm font-semibold"><input id="is-active" type="checkbox" name="is_active" value="1" @checked(old('is_active', $editingAutoReply?->is_active ?? true)) class="h-5 w-5 rounded border-slate-300 accent-green-700">Aktif</label>
            </div>
            <div class="flex justify-end gap-3 border-t border-slate-200 pt-5"><button type="button" data-close-panel class="h-11 w-[74px] rounded-lg border border-slate-300 bg-white text-sm font-semibold hover:bg-slate-100">Batal</button><button id="save-reply" type="submit" class="h-11 w-[92px] rounded-lg bg-slate-900 text-sm font-semibold text-white hover:bg-slate-700">Simpan</button></div>
        </form>
    </aside>

    <script>
        (() => {
            const panel = document.getElementById('reply-panel');
            const overlay = document.getElementById('panel-overlay');
            const form = document.getElementById('reply-form');
            const input = document.getElementById('keyword-entry');
            const chips = document.getElementById('keyword-chips');
            const keywordValue = document.getElementById('keyword-value');
            const response = document.getElementById('response');
            const priority = document.getElementById('priority');
            const active = document.getElementById('is-active');
            let keywords = [];
            let editId = null;
            let activeFilter = 'all';

            const renderKeywords = () => {
                chips.replaceChildren();
                keywords.forEach((keyword, index) => {
                    const chip = document.createElement('span');
                    chip.className = 'inline-flex items-center gap-1 rounded-md bg-[#eef2f7] px-2.5 py-1 text-[13px] text-slate-700';
                    const text = document.createElement('span');
                    text.textContent = keyword;
                    const remove = document.createElement('button');
                    remove.type = 'button';
                    remove.setAttribute('aria-label', `Hapus keyword ${keyword}`);
                    remove.className = 'rounded px-0.5 text-slate-500 hover:bg-slate-200 focus:outline-none focus:ring-1 focus:ring-slate-500';
                    remove.textContent = '×';
                    remove.addEventListener('click', () => { keywords.splice(index, 1); renderKeywords(); });
                    chip.append(text, remove);
                    chips.append(chip);
                });
                keywordValue.value = keywords.join(', ');
            };

            const addKeywords = (value) => {
                value.split(/[\r\n,]+/).map((item) => item.trim()).filter(Boolean).forEach((item) => {
                    if (!keywords.some((keyword) => keyword.toLocaleLowerCase() === item.toLocaleLowerCase())) keywords.push(item);
                });
                renderKeywords();
            };

            const openPanel = (data = null, preserve = false) => {
                form.reset();
                editId = data?.id ?? null;
                form.action = editId ? `{{ url('/agent/auto-replies') }}/${editId}` : `{{ route('agent.auto-replies.store') }}`;
                form.querySelector('input[name="_method"]')?.remove();
                if (editId) {
                    const method = document.createElement('input'); method.type = 'hidden'; method.name = '_method'; method.value = 'PUT'; form.append(method);
                }
                document.getElementById('panel-title').textContent = editId ? 'Ubah auto-reply' : 'Tambah auto-reply';
                response.value = data?.response ?? '';
                priority.value = data?.priority ?? '0';
                active.checked = data ? data.active === '1' : true;
                keywords = data?.keywords ? data.keywords.split('|').filter(Boolean) : [];
                if (preserve) {
                    response.value = {{ Illuminate\Support\Js::from(old('response', '')) }};
                    priority.value = {{ Illuminate\Support\Js::from(old('priority', 0)) }};
                    active.checked = {{ Illuminate\Support\Js::from((bool) old('is_active', true)) }};
                    keywords = [];
                    addKeywords({{ Illuminate\Support\Js::from(old('keywords', '')) }});
                }
                renderKeywords();
                panel.setAttribute('aria-hidden', 'false');
                overlay.classList.remove('hidden');
                requestAnimationFrame(() => panel.classList.remove('translate-x-full'));
                document.body.classList.add('overflow-hidden');
                input.focus();
            };

            const closePanel = () => {
                panel.classList.add('translate-x-full');
                panel.setAttribute('aria-hidden', 'true');
                overlay.classList.add('hidden');
                document.body.classList.remove('overflow-hidden');
            };

            input.addEventListener('keydown', (event) => {
                if (event.key === 'Enter' || event.key === ',') { event.preventDefault(); addKeywords(input.value); input.value = ''; }
                if (event.key === 'Backspace' && !input.value && keywords.length) { keywords.pop(); renderKeywords(); }
            });
            input.addEventListener('paste', (event) => {
                const text = event.clipboardData?.getData('text') ?? '';
                if (/[\r\n,]/.test(text)) { event.preventDefault(); addKeywords(text); }
            });
            document.querySelectorAll('[data-open-panel]').forEach((button) => button.addEventListener('click', () => openPanel()));
            document.querySelectorAll('[data-close-panel]').forEach((button) => button.addEventListener('click', closePanel));
            overlay.addEventListener('click', closePanel);
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !panel.classList.contains('translate-x-full')) closePanel(); });
            document.querySelectorAll('[data-edit-reply]').forEach((link) => link.addEventListener('click', (event) => { event.preventDefault(); openPanel({ id: link.dataset.id, response: link.dataset.response, keywords: link.dataset.keywords, priority: link.dataset.priority, active: link.dataset.active }); }));

            const search = document.getElementById('reply-search');
            const cards = [...document.querySelectorAll('[data-reply-card]')];
            const noResults = document.getElementById('no-results');
            const emptyList = document.getElementById('empty-list');
            const updateList = () => {
                const term = search.value.trim().toLocaleLowerCase();
                let shown = 0;
                cards.forEach((card) => {
                    const visible = (activeFilter === 'all' || card.dataset.status === activeFilter) && card.dataset.search.includes(term);
                    card.classList.toggle('hidden', !visible);
                    if (visible) shown++;
                });
                noResults.classList.toggle('hidden', shown > 0 || cards.length === 0);
            };
            search.addEventListener('input', updateList);
            document.querySelectorAll('[data-filter]').forEach((button) => button.addEventListener('click', () => {
                activeFilter = button.dataset.filter;
                document.querySelectorAll('[data-filter]').forEach((item) => {
                    const selected = item === button;
                    item.classList.toggle('border-slate-900', selected); item.classList.toggle('bg-slate-900', selected); item.classList.toggle('text-white', selected);
                    item.classList.toggle('border-slate-300', !selected); item.classList.toggle('bg-white', !selected); item.classList.toggle('text-slate-700', !selected);
                });
                updateList();
            }));

            document.querySelectorAll('[data-confirm-delete]').forEach((deleteForm) => deleteForm.addEventListener('submit', (event) => {
                if (!window.confirm('Hapus auto-reply ini?')) event.preventDefault();
            }));
            form.addEventListener('submit', (event) => {
                addKeywords(input.value); input.value = '';
                if (!keywords.length) { event.preventDefault(); input.focus(); document.querySelector('[data-error="keywords"]').textContent = 'Minimal satu keyword wajib diisi.'; document.querySelector('[data-error="keywords"]').classList.remove('hidden'); return; }
                const saveButton = document.getElementById('save-reply'); saveButton.disabled = true; saveButton.textContent = 'Menyimpan…';
            });

            document.querySelectorAll('[data-error]').forEach((error) => { if (error.textContent.trim()) error.classList.remove('hidden'); });
            const shouldOpen = {{ Illuminate\Support\Js::from($editingAutoReply !== null || $errors->any()) }};
            if (shouldOpen) {
                const isEditing = {{ Illuminate\Support\Js::from($editingAutoReply !== null) }};
                const oldData = isEditing ? { id: {{ Illuminate\Support\Js::from($editingAutoReply?->id) }}, response: {{ Illuminate\Support\Js::from($editingAutoReply?->response) }}, keywords: {{ Illuminate\Support\Js::from($editingAutoReply?->keywords->pluck('keyword')->implode('|')) }}, priority: {{ Illuminate\Support\Js::from($editingAutoReply?->priority) }}, active: {{ Illuminate\Support\Js::from($editingAutoReply?->is_active ? '1' : '0') }} } : null;
                openPanel(oldData, {{ Illuminate\Support\Js::from($errors->any()) }});
            }

            const sidebar = document.getElementById('agent-sidebar');
            const sidebarToggle = document.getElementById('sidebar-toggle');
            sidebarToggle.addEventListener('click', () => {
                const isOpen = sidebar.classList.toggle('translate-x-0');
                sidebar.classList.toggle('-translate-x-full', !isOpen);
                sidebarToggle.setAttribute('aria-expanded', String(isOpen));
            });
        })();
    </script>
</body>
</html>
