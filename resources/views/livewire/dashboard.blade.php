@php
    // Search text per menu item: label, description and section, lower-cased.
    $haystack = fn ($section, $item) => mb_strtolower($item['label'] . ' ' . $item['description'] . ' ' . $section['title']);
    $all = collect($sections)->flatMap(fn ($s) => collect($s['items'])->map(fn ($i) => $haystack($s, $i)))->values();
@endphp
<div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-8"
     x-data="{ q: '', hit(h) { const t = this.q.toLowerCase().trim(); return !t || h.includes(t); } }">
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-gray-900">Halo, {{ auth()->user()->full_name }}!</h2>
        <p class="mt-1 text-gray-500">Selamat datang kembali.@if ($role) Anda login sebagai <strong class="text-gray-700">{{ $role }}</strong>.@endif</p>
    </div>

    <div class="mb-8 max-w-lg">
        <label for="menu-search" class="sr-only">Cari menu</label>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                <x-icon name="search" />
            </span>
            <input id="menu-search" type="search" x-model="q" placeholder="Cari menu, misalnya: stok, pinjaman…" autocomplete="off"
                   class="w-full rounded-lg border-gray-200 bg-white py-2.5 pl-10 pr-4 text-gray-700 shadow-sm focus:border-brand-500 focus:ring-brand-500">
        </div>
    </div>

    @foreach ($sections as $section)
        {{-- A section hides itself when the search matches none of its items. --}}
        <section class="mb-10" x-show="@js(collect($section['items'])->map(fn ($i) => $haystack($section, $i))->values()).some(h => hit(h))">
            <h3 class="mb-3 text-sm font-semibold uppercase tracking-wider text-gray-500">{{ $section['title'] }}</h3>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($section['items'] as $item)
                    <a href="{{ route($item['route']) }}" x-show="hit(@js($haystack($section, $item)))"
                       @class([
                           'group flex items-start gap-4 rounded-lg p-5 shadow-sm transition hover:shadow-md focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2',
                           'bg-brand-900 text-white hover:bg-brand-800' => $item['featured'] ?? false,
                           'bg-white text-gray-800' => !($item['featured'] ?? false),
                       ])>
                        <span @class([
                            'flex h-10 w-10 shrink-0 items-center justify-center rounded-lg',
                            'bg-white/15 text-white' => $item['featured'] ?? false,
                            'bg-brand-50 text-brand-800 group-hover:bg-brand-100' => !($item['featured'] ?? false),
                        ])>
                            <x-icon :name="$item['icon']" class="h-6 w-6" />
                        </span>
                        <span class="min-w-0">
                            <span class="block font-semibold">{{ $item['label'] }}</span>
                            <span @class(['mt-0.5 block text-sm', 'text-brand-100' => $item['featured'] ?? false, 'text-gray-500' => !($item['featured'] ?? false)])>{{ $item['description'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach

    <p x-show="!@js($all).some(h => hit(h))" x-cloak class="text-gray-500">
        Tidak ada menu yang cocok dengan "<span x-text="q"></span>".
    </p>
</div>
