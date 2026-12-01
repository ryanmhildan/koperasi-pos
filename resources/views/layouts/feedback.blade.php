{{--
    App-wide feedback:
    - toasts: Livewire `dispatch('toast', type:, message:)`, messages flashed during an action
      (App\Livewire\Hooks\FlashMessagesAsToasts) and flashes carried over a redirect;
    - a thin progress bar while a Livewire request runs longer than a moment;
    - the clicked button is marked busy (spinner, no second click) until its request ends;
    - request errors (expired session, no access, server error) as toasts instead of
      Livewire's English dialogs;
    - on phones, tables become labelled stacked cards (see .table-stack in app.css).
--}}
@php
    $initialToasts = collect(['success' => 'success', 'message' => 'success', 'error' => 'error'])
        ->filter(fn ($type, $key) => filled(session($key)))
        ->map(fn ($type, $key) => ['type' => $type, 'message' => (string) session($key)])
        ->values();
@endphp

<div x-data="{
        toasts: [],
        add(t) {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, type: t.type === 'error' ? 'error' : 'success', message: t.message });
            setTimeout(() => this.remove(id), t.type === 'error' ? 8000 : 4500);
        },
        remove(id) { this.toasts = this.toasts.filter(t => t.id !== id); },
     }"
     x-init="@js($initialToasts).forEach(t => add(t))"
     @toast.window="add($event.detail)"
     class="pointer-events-none fixed inset-x-0 top-3 z-[100] flex flex-col items-center gap-2 px-4 sm:items-end sm:right-4 sm:left-auto"
     aria-live="polite" role="status">
    <template x-for="t in toasts" :key="t.id">
        <div x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0"
             class="pointer-events-auto flex w-full max-w-sm items-start gap-3 rounded-lg bg-white p-4 shadow-lg ring-1"
             :class="t.type === 'error' ? 'ring-red-200' : 'ring-green-200'">
            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-white text-xs font-bold"
                  :class="t.type === 'error' ? 'bg-red-600' : 'bg-green-600'" x-text="t.type === 'error' ? '!' : '✓'" aria-hidden="true"></span>
            <p class="flex-1 text-sm text-gray-800" x-text="t.message"></p>
            <button type="button" @click="remove(t.id)" class="text-gray-400 hover:text-gray-600" aria-label="Tutup">
                <x-icon name="close" class="h-4 w-4" />
            </button>
        </div>
    </template>
</div>

<div id="request-progress" class="pointer-events-none fixed inset-x-0 top-0 z-[110] h-0.5 opacity-0 transition-opacity duration-200" aria-hidden="true">
    <div class="h-full w-full origin-left bg-brand-500 animate-[progress_1.2s_ease-in-out_infinite]"></div>
</div>

<script>
    document.addEventListener('livewire:init', () => {
        const toast = (type, message) => window.dispatchEvent(new CustomEvent('toast', { detail: { type, message } }));
        const bar = document.getElementById('request-progress');
        let inFlight = 0, showTimer = null;

        // Mark the button/link that started a request as busy, so it cannot be clicked twice.
        document.addEventListener('click', (e) => {
            const el = e.target.closest('[wire\\:click], form[wire\\:submit] [type=submit], form[wire\\:submit\\.prevent] [type=submit]');
            if (el && !el.hasAttribute('data-no-busy')) el.setAttribute('data-busy', '');
        }, true);

        const done = () => {
            inFlight = Math.max(0, inFlight - 1);
            if (inFlight > 0) return;
            clearTimeout(showTimer);
            bar.classList.add('opacity-0');
            document.querySelectorAll('[data-busy]').forEach(el => el.removeAttribute('data-busy'));
        };

        // Phones show tables as stacked cards (app.css, .table-stack); label each cell with
        // its column heading. Runs on load and after every Livewire update re-renders rows.
        const stackTables = () => document.querySelectorAll('table:not(.no-stack)').forEach((table) => {
            table.classList.add('table-stack');
            const headings = [...table.querySelectorAll('thead th')].map(th => th.textContent.replace(/\s+/g, ' ').trim());
            table.querySelectorAll('tbody tr, tfoot tr').forEach((tr) => {
                [...tr.children].forEach((td, i) => {
                    if (!td.hasAttribute('data-label')) td.setAttribute('data-label', td.colSpan > 1 ? '' : (headings[i] ?? ''));
                });
            });
        });
        stackTables();
        Livewire.hook('commit', ({ succeed }) => succeed(() => queueMicrotask(stackTables)));

        Livewire.hook('request', ({ respond, succeed, fail }) => {
            inFlight++;
            clearTimeout(showTimer);
            // Only show the bar when a request takes noticeable time.
            showTimer = setTimeout(() => bar.classList.remove('opacity-0'), 250);

            // Each request finishes exactly once, also when the connection drops.
            let finished = false;
            const finish = () => { if (!finished) { finished = true; done(); } };
            respond(finish);
            succeed(finish);

            fail(({ status, preventDefault }) => {
                finish();
                if (status === 419) {
                    preventDefault();
                    toast('error', 'Sesi Anda sudah berakhir. Muat ulang halaman lalu coba lagi.');
                } else if (status === 403) {
                    preventDefault();
                    toast('error', 'Anda tidak punya akses untuk aksi ini.');
                } else if (!@js(config('app.debug'))) {
                    // In development Livewire's error dialog is more useful, so keep it there.
                    preventDefault();
                    toast('error', status ? 'Terjadi kesalahan di server. Coba lagi sebentar lagi.' : 'Tidak dapat terhubung ke server. Periksa koneksi Anda.');
                }
            });
        });
    });
</script>
