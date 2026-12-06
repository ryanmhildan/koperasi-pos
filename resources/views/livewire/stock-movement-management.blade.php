<div>
    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    <div class="flex justify-end items-center mb-4">
                        <x-text-input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari produk atau lokasi..." class="w-1/3" />
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Produk</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Lokasi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Kuantitas</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Referensi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($stockMovements as $movement)
                                    <tr>
                                        @php
                                            // movement_date has no time; created_at does.
                                            $out = $movement->movement_type === 'out';
                                            $source = match ($movement->reference_type) {
                                                'purchase' => 'Penerimaan barang',
                                                'sales' => 'Penjualan',
                                                'void_sales' => 'Pembatalan penjualan',
                                                'stock_opname' => 'Stock opname',
                                                default => $movement->reference_type ? ucfirst(str_replace('_', ' ', class_basename($movement->reference_type))) : null,
                                            };
                                        @endphp
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $movement->movement_date->isoFormat('D MMM YYYY') }}, {{ $movement->created_at?->format('H:i') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $movement->product->product_name ?? 'N/A' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $movement->location->location_name ?? 'N/A' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            <span @class(['px-2 inline-flex text-xs leading-5 font-semibold rounded-full', 'bg-green-100 text-green-800' => $movement->movement_type === 'in', 'bg-red-100 text-red-800' => $out, 'bg-gray-100 text-gray-800' => !in_array($movement->movement_type, ['in', 'out'])])>
                                                {{ ['in' => 'Masuk', 'out' => 'Keluar', 'adjustment' => 'Penyesuaian'][$movement->movement_type] ?? $movement->movement_type }}
                                            </span>
                                        </td>
                                        <td @class(['px-6 py-4 whitespace-nowrap text-right font-semibold tabular-nums', 'text-red-600' => $out, 'text-green-600' => !$out])>
                                            {{ $out ? '−' : '+' }}{{ number_format(abs($movement->quantity), 0, ',', '.') }}
                                        </td>
                                        <td class="px-6 py-4">
                                            @if ($movement->reference_type === 'stock_opname' && auth()->user()->can('edit stock'))
                                                <a href="{{ route('pos.stock-opname.index', ['lihat' => $movement->reference_id]) }}" class="font-medium text-brand-700 hover:underline">{{ $source }} #{{ $movement->reference_id }}</a>
                                            @else
                                                {{ $source ? $source . ($movement->reference_id ? ' #' . $movement->reference_id : '') : '-' }}
                                            @endif
                                            @if ($movement->notes)<div class="text-xs text-gray-500">{{ $movement->notes }}</div>@endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $movement->createdBy->full_name ?? 'Sistem' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-6 py-4 whitespace-nowrap text-center text-gray-500">
                                            Tidak ada data pergerakan stok ditemukan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $stockMovements->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>