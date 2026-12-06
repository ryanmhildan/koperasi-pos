<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-4">
    <div class="flex justify-end">
        <a href="{{ route('pos.stock-opname.create') }}"
           class="inline-flex items-center gap-2 rounded-md bg-brand-900 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-brand-800">
            <x-icon name="clipboard" class="h-4 w-4" /> Mulai hitung stok
        </a>
    </div>

    <div class="rounded-lg bg-white p-5 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                        <th class="py-2 pr-4">Tanggal</th>
                        <th class="py-2 pr-4">Lokasi</th>
                        <th class="py-2 pr-4">Dihitung oleh</th>
                        <th class="py-2 pr-4 text-right">Produk</th>
                        <th class="py-2 pr-4 text-right">Selisih</th>
                        <th class="py-2 pr-4 text-right">Nilai selisih</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($opnames as $o)
                        <tr wire:key="opname-{{ $o->opname_id }}" @class(['bg-brand-50/50' => $open?->opname_id === $o->opname_id])>
                            <td class="py-3 pr-4 whitespace-nowrap">
                                {{ $o->created_at->isoFormat('D MMM YYYY, HH:mm') }}
                                @if ($o->notes)<div class="text-xs text-gray-500">{{ $o->notes }}</div>@endif
                            </td>
                            <td class="py-3 pr-4">{{ $o->location->location_name ?? '-' }}</td>
                            <td class="py-3 pr-4">{{ $o->creator->full_name ?? '-' }}</td>
                            <td class="py-3 pr-4 text-right tabular-nums">{{ $o->items_count }}</td>
                            <td class="py-3 pr-4 text-right tabular-nums">{{ $o->different_count }}</td>
                            <td @class(['py-3 pr-4 text-right tabular-nums', 'text-red-700' => $o->value_sum < 0, 'text-green-700' => $o->value_sum > 0])>@rupiahSigned($o->value_sum ?? 0)</td>
                            <td class="py-3 text-right">
                                <button type="button" wire:click="toggle({{ $o->opname_id }})" data-no-busy class="font-medium text-brand-700 hover:underline">
                                    {{ $open?->opname_id === $o->opname_id ? 'Tutup' : 'Rincian' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-6 text-center text-gray-500">Belum ada stock opname. Mulai dengan menghitung stok satu lokasi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $opnames->links() }}</div>
    </div>

    @if ($open)
        <div class="rounded-lg bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-gray-900">Selisih pada opname {{ $open->created_at->isoFormat('D MMMM YYYY, HH:mm') }}</h3>
            <div class="overflow-x-auto">
                <table class="mt-3 min-w-full divide-y divide-gray-100 text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                            <th class="py-2 pr-4">Produk</th>
                            <th class="py-2 pr-4 text-right">Tercatat</th>
                            <th class="py-2 pr-4 text-right">Hasil hitung</th>
                            <th class="py-2 pr-4 text-right">Selisih</th>
                            <th class="py-2 pr-4 text-right">Nilai</th>
                            <th class="py-2">Alasan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($open->items as $item)
                            <tr>
                                <td class="py-2 pr-4">{{ $item->product->product_name ?? '-' }} <span class="text-gray-400">{{ $item->product->product_code ?? '' }}</span></td>
                                <td class="py-2 pr-4 text-right tabular-nums">{{ $item->system_qty }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums">{{ $item->counted_qty }}</td>
                                <td @class(['py-2 pr-4 text-right tabular-nums font-semibold', 'text-red-700' => $item->difference < 0, 'text-green-700' => $item->difference > 0])>{{ $item->difference > 0 ? '+' : '' }}{{ $item->difference }}</td>
                                <td class="py-2 pr-4 text-right tabular-nums">@rupiahSigned($item->value)</td>
                                <td class="py-2">{{ $reasons[$item->reason] ?? '-' }}@if ($item->note)<span class="text-gray-500"> · {{ $item->note }}</span>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-gray-500">Semua produk yang dihitung sesuai dengan stok tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
