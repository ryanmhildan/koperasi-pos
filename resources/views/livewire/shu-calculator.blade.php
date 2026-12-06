<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    {{-- Inputs --}}
    <div class="rounded-lg bg-white p-5 shadow-sm">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <x-input-label for="year" value="Tahun buku" />
                <select id="year" wire:model.live="year" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($years as $y)
                        <option value="{{ $y }}">{{ $y }}</option>
                    @endforeach
                </select>
                @error('year') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <x-input-label for="totalShu" value="Total SHU tahun ini" />
                <x-money-input id="totalShu" wire:model.live.debounce.500ms="totalShu" class="mt-1" placeholder="Dari laporan keuangan" />
                @error('totalShu') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <x-input-label for="modalPercent" value="Jasa modal (% dari SHU)" />
                <x-text-input id="modalPercent" type="number" step="0.5" min="0" max="100" wire:model.live.debounce.500ms="modalPercent" class="mt-1 block w-full" />
                @error('modalPercent') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
            <div>
                <x-input-label for="usahaPercent" value="Jasa usaha (% dari SHU)" />
                <x-text-input id="usahaPercent" type="number" step="0.5" min="0" max="100" wire:model.live.debounce.500ms="usahaPercent" class="mt-1 block w-full" />
                @error('usahaPercent') <span class="text-xs text-red-600">{{ $message }}</span> @enderror
            </div>
        </div>
        <p class="mt-4 text-sm text-gray-500">
            <strong class="text-gray-700">Jasa modal</strong> dibagi sesuai simpanan pokok + wajib anggota per 31 Desember.
            <strong class="text-gray-700">Jasa usaha</strong> dibagi sesuai belanja anggota selama tahun itu (pembayaran wallet, atau transaksi yang pelanggannya dipilih di kasir).
            Persentase mengikuti AD/ART; nilai awalnya diatur di <code>config/koperasi.php</code>. Halaman ini hanya menghitung, tidak memindahkan uang.
        </p>
    </div>

    @if (!$calc)
        <div class="rounded-lg border border-dashed border-gray-300 bg-white p-8 text-center text-gray-500">
            Isi total SHU tahun {{ $year }} untuk melihat pembagiannya per anggota.
        </div>
    @else
        {{-- Summary --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div class="rounded-lg bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Jasa modal ({{ rtrim(rtrim(number_format($calc->modalPercent, 2, ',', '.'), '0'), ',') }}%)</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">@rupiah($calc->modalPool())</p>
                <p class="mt-1 text-xs text-gray-500">Dibagi atas simpanan @rupiah($rows->sum('savings'))</p>
            </div>
            <div class="rounded-lg bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Jasa usaha ({{ rtrim(rtrim(number_format($calc->usahaPercent, 2, ',', '.'), '0'), ',') }}%)</p>
                <p class="mt-1 text-2xl font-bold text-gray-900">@rupiah($calc->usahaPool())</p>
                <p class="mt-1 text-xs text-gray-500">Dibagi atas belanja @rupiah($rows->sum('purchases'))</p>
            </div>
            <div class="rounded-lg bg-white p-5 shadow-sm">
                <p class="text-sm text-gray-500">Total dibagikan ke anggota</p>
                <p class="mt-1 text-2xl font-bold text-green-700">@rupiah($rows->sum('total'))</p>
                @php($undistributed = $calc->modalPool() + $calc->usahaPool() - $rows->sum('total'))
                <p class="mt-1 text-xs text-gray-500">
                    Belum dibagikan @rupiah($undistributed)
                    {{ $undistributed > count($rows) ? '(bagian yang tidak punya dasar pembagian, lihat catatan di bawah)' : '(sisa pembulatan ke rupiah)' }}
                </p>
            </div>
        </div>

        @if ($rows->sum('savings') === 0 || $rows->sum('purchases') === 0)
            <div class="rounded-lg border border-yellow-300 bg-yellow-50 p-4 text-sm text-yellow-900">
                @if ($rows->sum('savings') === 0) Belum ada simpanan pokok/wajib tercatat sampai akhir {{ $calc->year }}, jadi jasa modal belum bisa dibagi. @endif
                @if ($rows->sum('purchases') === 0) Belum ada belanja anggota tercatat di {{ $calc->year }}, jadi jasa usaha belum bisa dibagi. @endif
            </div>
        @endif

        {{-- Per member --}}
        <div class="rounded-lg bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gray-900">Pembagian per anggota · {{ $calc->year }}</h3>
                <x-primary-button type="button" wire:click="export">Ekspor CSV</x-primary-button>
            </div>
            <div class="overflow-x-auto">
                <table class="mt-3 min-w-full divide-y divide-gray-100 text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                            <th class="py-2 pr-4">Anggota</th>
                            <th class="py-2 pr-4 text-right">Simpanan pokok + wajib</th>
                            <th class="py-2 pr-4 text-right">Belanja</th>
                            <th class="py-2 pr-4 text-right">Jasa modal</th>
                            <th class="py-2 pr-4 text-right">Jasa usaha</th>
                            <th class="py-2 text-right">Total SHU</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($rows as $r)
                            <tr wire:key="shu-{{ $r->member->user_id }}">
                                <td class="py-2 pr-4">
                                    <div class="font-medium text-gray-900">{{ $r->member->full_name }}</div>
                                    <div class="text-xs text-gray-500">NRP {{ $r->member->nrp }}</div>
                                </td>
                                <td class="py-2 pr-4 text-right tabular-nums">@rupiah($r->savings)</td>
                                <td class="py-2 pr-4 text-right tabular-nums">@rupiah($r->purchases)</td>
                                <td class="py-2 pr-4 text-right tabular-nums">@rupiah($r->modal)</td>
                                <td class="py-2 pr-4 text-right tabular-nums">@rupiah($r->usaha)</td>
                                <td class="py-2 text-right font-semibold tabular-nums">@rupiah($r->total)</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
