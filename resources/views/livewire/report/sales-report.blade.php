<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- Filters --}}
    <div class="bg-white rounded-lg shadow-sm p-4 sm:p-5">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <div>
                <x-input-label for="from" value="Dari tanggal" />
                <x-text-input id="from" type="date" class="mt-1 block w-full" wire:model.live="from" />
            </div>
            <div>
                <x-input-label for="to" value="Sampai tanggal" />
                <x-text-input id="to" type="date" class="mt-1 block w-full" wire:model.live="to" />
            </div>
            <div>
                <x-input-label for="location" value="Lokasi" />
                <select id="location" wire:model.live="locationId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua lokasi</option>
                    @foreach ($locations as $location)
                        <option value="{{ $location->location_id }}">{{ $location->location_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-wrap gap-2 lg:justify-end">
                @can('export reports')
                    <a href="{{ route('report.sales.export', ['dari' => $report->from->toDateString(), 'sampai' => $report->to->toDateString(), 'lokasi' => $locationId ?: null]) }}"
                       class="inline-flex items-center gap-2 rounded-md bg-brand-900 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white hover:bg-brand-800">
                        <x-icon name="download" class="h-4 w-4" /> Ekspor Excel (CSV)
                    </a>
                @endcan
            </div>
        </div>
        <div class="mt-3 flex flex-wrap gap-2 text-sm">
            @foreach (['today' => 'Hari ini', 'week' => 'Minggu ini', 'month' => 'Bulan ini', 'last-month' => 'Bulan lalu'] as $key => $label)
                <button type="button" wire:click="range('{{ $key }}')" data-no-busy
                        class="rounded-full border border-gray-200 px-3 py-1 text-gray-600 hover:border-brand-300 hover:bg-brand-50 hover:text-brand-800">{{ $label }}</button>
            @endforeach
        </div>
    </div>

    {{-- Summary --}}
    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-lg bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Omzet</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">@rupiah($summary['revenue'])</p>
            <p class="mt-1 text-xs text-gray-500">{{ $summary['count'] }} transaksi · rata-rata @rupiah($summary['average'])</p>
        </div>
        <div class="rounded-lg bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Laba kotor</p>
            <p class="mt-1 text-2xl font-bold {{ $summary['profit'] >= 0 ? 'text-green-700' : 'text-red-700' }}">@rupiah($summary['profit'])</p>
            <p class="mt-1 text-xs text-gray-500">
                Margin {{ $summary['margin'] === null ? '-' : number_format($summary['margin'], 1, ',', '.') . '%' }}
            </p>
        </div>
        <div class="rounded-lg bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Harga pokok terjual</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">@rupiah($summary['cost'])</p>
            <p class="mt-1 text-xs text-gray-500">Rata-rata harga beli saat terjual</p>
        </div>
        <div class="rounded-lg bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Diskon diberikan</p>
            <p class="mt-1 text-2xl font-bold text-gray-900">@rupiah($summary['discount'])</p>
            <p class="mt-1 text-xs text-gray-500">Sudah dikurangkan dari omzet</p>
        </div>
    </div>

    @if ($summary['missingCost'] > 0)
        <div class="rounded-lg border border-yellow-300 bg-yellow-50 p-4 text-sm text-yellow-900">
            {{ $summary['missingCost'] }} baris penjualan belum punya harga pokok (produk tanpa riwayat penerimaan barang), jadi laba kotor terlihat lebih besar dari sebenarnya.
            Catat penerimaan barang (GRN) dengan harga beli agar harga pokoknya terisi.
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Per day --}}
        <div class="rounded-lg bg-white p-5 shadow-sm lg:col-span-2">
            <h3 class="font-semibold text-gray-900">Penjualan per hari</h3>
            @php($max = max(1, $days->max('revenue') ?? 0))
            <table class="mt-3 min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                        <th class="py-2">Tanggal</th>
                        <th class="py-2">Omzet</th>
                        <th class="py-2 text-right">Transaksi</th>
                        <th class="py-2 text-right">Laba kotor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($days as $day)
                        <tr>
                            <td class="py-2 whitespace-nowrap">{{ $day->day->isoFormat('ddd, D MMM') }}</td>
                            <td class="py-2 w-1/2">
                                <div class="flex items-center gap-2">
                                    <div class="h-2 rounded bg-brand-500" style="width: {{ max(2, round($day->revenue / $max * 100)) }}%"></div>
                                    <span class="whitespace-nowrap tabular-nums">@rupiah($day->revenue)</span>
                                </div>
                            </td>
                            <td class="py-2 text-right tabular-nums">{{ $day->count }}</td>
                            <td class="py-2 text-right tabular-nums">@rupiah($day->profit)</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-gray-500">Belum ada penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Payment methods --}}
        <div class="rounded-lg bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-gray-900">Metode pembayaran</h3>
            <ul class="mt-3 divide-y divide-gray-100 text-sm">
                @forelse ($methods as $m)
                    <li class="flex items-center justify-between py-2">
                        <span>{{ $m->method === 'wallet' ? 'Wallet simpanan' : 'Tunai' }} <span class="text-gray-500">({{ $m->n }})</span></span>
                        <span class="font-semibold tabular-nums">@rupiah($m->revenue)</span>
                    </li>
                @empty
                    <li class="py-2 text-gray-500">-</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- Top products --}}
    <div class="rounded-lg bg-white p-5 shadow-sm">
        <h3 class="font-semibold text-gray-900">Produk terlaris</h3>
        <div class="overflow-x-auto">
            <table class="mt-3 min-w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                        <th class="py-2">#</th>
                        <th class="py-2">Produk</th>
                        <th class="py-2 text-right">Terjual</th>
                        <th class="py-2 text-right">Omzet</th>
                        <th class="py-2 text-right">Laba kotor</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($products as $i => $p)
                        <tr>
                            <td class="py-2 text-gray-500">{{ $i + 1 }}</td>
                            <td class="py-2">{{ $p->product_name }} <span class="text-gray-400">{{ $p->product_code }}</span></td>
                            <td class="py-2 text-right tabular-nums">{{ number_format($p->qty, 0, ',', '.') }}</td>
                            <td class="py-2 text-right tabular-nums">@rupiah($p->revenue)</td>
                            <td class="py-2 text-right tabular-nums">@rupiah($p->profit)</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-gray-500">Belum ada penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
