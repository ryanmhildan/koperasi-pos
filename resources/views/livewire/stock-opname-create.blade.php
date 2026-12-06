<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-4">
    @if (session()->has('error'))
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">{{ session('error') }}</div>
    @endif

    {{-- Where and what --}}
    <div class="rounded-lg bg-white p-5 shadow-sm">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <x-input-label for="location" value="Lokasi yang dihitung" />
                <select id="location" wire:model.live="locationId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($locations as $location)
                        <option value="{{ $location->location_id }}">{{ $location->location_name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="category" value="Kategori" />
                <select id="category" wire:model.live="categoryId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->category_id }}">{{ $category->category_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <x-input-label for="search" value="Cari produk" />
                <x-text-input id="search" type="search" wire:model.live.debounce.300ms="search" class="mt-1 block w-full" placeholder="Nama, kode, atau barcode" />
            </div>
        </div>
        <p class="mt-3 text-sm text-gray-500">
            Isi kolom <strong class="text-gray-700">Hasil hitung</strong> untuk produk yang dihitung; yang dikosongkan tidak diubah.
            Stok akan disamakan dengan hasil hitung saat disimpan.
            <button type="button" wire:click="fillWithSystem" class="font-medium text-brand-700 hover:underline">Isi semua yang tampil sesuai stok tercatat</button>
            lalu ubah yang berbeda.
        </p>
    </div>

    {{-- Products --}}
    <div class="rounded-lg bg-white p-5 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                        <th class="py-2 pr-4">Produk</th>
                        <th class="py-2 pr-4 text-right">Tercatat</th>
                        <th class="py-2 pr-4">Hasil hitung</th>
                        <th class="py-2 pr-4 text-right">Selisih</th>
                        <th class="py-2 pr-4">Alasan selisih</th>
                        <th class="py-2">Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($products as $p)
                        @php
                            $raw = $counts[$p->product_id] ?? '';
                            $counted = is_numeric($raw) ? (int) $raw : null;
                            $diff = $counted === null ? null : $counted - $p->system_qty;
                        @endphp
                        <tr wire:key="opname-{{ $p->product_id }}" @class(['bg-yellow-50' => $diff, 'bg-green-50/40' => $diff === 0])>
                            <td class="py-2 pr-4">
                                <div class="font-medium text-gray-900">{{ $p->product_name }}</div>
                                <div class="text-xs text-gray-500">{{ $p->product_code }} · {{ $p->category->category_name ?? '-' }}</div>
                            </td>
                            <td class="py-2 pr-4 text-right tabular-nums">{{ number_format($p->system_qty, 0, ',', '.') }}</td>
                            <td class="py-2 pr-4">
                                <input type="number" min="0" step="1" inputmode="numeric" wire:model.live.debounce.400ms="counts.{{ $p->product_id }}"
                                       class="w-24 rounded-md border-gray-300 text-right shadow-sm focus:border-indigo-500 focus:ring-indigo-500" aria-label="Hasil hitung {{ $p->product_name }}">
                                @error('counts.' . $p->product_id) <div class="text-xs text-red-600">{{ $message }}</div> @enderror
                            </td>
                            <td class="py-2 pr-4 text-right tabular-nums whitespace-nowrap">
                                @if ($diff === null)
                                    <span class="text-gray-300">-</span>
                                @elseif ($diff === 0)
                                    <span class="text-green-700">Sesuai</span>
                                @else
                                    <span @class(['font-semibold', 'text-red-700' => $diff < 0, 'text-green-700' => $diff > 0])>{{ $diff > 0 ? '+' : '' }}{{ $diff }}</span>
                                    @if ($p->unit_cost > 0)
                                        <div class="text-xs text-gray-500">@rupiahSigned($diff * $p->unit_cost)</div>
                                    @endif
                                @endif
                            </td>
                            <td class="py-2 pr-4">
                                @if ($diff)
                                    <select wire:model.live="reasons.{{ $p->product_id }}" @class(['w-full rounded-md shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500', 'border-red-300' => empty($reasons[$p->product_id]), 'border-gray-300' => !empty($reasons[$p->product_id])])>
                                        <option value="">Pilih alasan…</option>
                                        @foreach ($reasonOptions as $key => $label)
                                            <option value="{{ $key }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                @endif
                            </td>
                            <td class="py-2">
                                @if ($diff)
                                    <input type="text" wire:model.blur="itemNotes.{{ $p->product_id }}" maxlength="255" placeholder="Opsional"
                                           class="w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-6 text-center text-gray-500">Tidak ada produk yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Summary and save (stays in view while scrolling the list) --}}
    <div class="sticky bottom-0 z-10 -mx-4 border-t border-gray-200 bg-white/95 px-4 py-4 backdrop-blur sm:mx-0 sm:rounded-lg sm:border sm:shadow-sm">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="text-sm text-gray-600">
                <strong class="text-gray-900">{{ $summary['counted'] }}</strong> produk dihitung ·
                <strong @class(['text-gray-900' => !$summary['different'], 'text-yellow-800' => $summary['different']])>{{ $summary['different'] }}</strong> selisih ·
                nilai selisih <strong @class(['text-red-700' => $summary['value'] < 0, 'text-green-700' => $summary['value'] > 0, 'text-gray-900' => $summary['value'] == 0])>@rupiahSigned($summary['value'])</strong>
                @if ($summary['missingReason'])
                    <span class="ml-1 text-red-700">· {{ $summary['missingReason'] }} selisih belum diberi alasan</span>
                @endif
            </div>
            <div class="flex flex-1 items-center gap-3 sm:justify-end">
                <x-text-input type="text" wire:model.blur="notes" maxlength="255" placeholder="Catatan opname (opsional)" class="w-full sm:w-64" />
                <x-primary-button type="button" wire:click="save"
                    wire:confirm="Simpan hasil hitung {{ $summary['counted'] }} produk? Stok akan disamakan dengan hasil hitung."
                    :disabled="$summary['counted'] === 0 || $summary['missingReason'] > 0">Simpan opname</x-primary-button>
            </div>
        </div>
    </div>
</div>
