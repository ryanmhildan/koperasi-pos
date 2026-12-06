<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    @php
        $labels = [
            'lunas' => ['Lunas', 'bg-green-100 text-green-800'],
            'menunggu' => ['Menunggu persetujuan', 'bg-blue-100 text-blue-800'],
            'kurang' => ['Kurang', 'bg-yellow-100 text-yellow-800'],
            'belum' => ['Belum bayar', 'bg-red-100 text-red-800'],
        ];
        $paidCount = $counts['lunas'] ?? 0;
        $targetTotal = $total * $target;
    @endphp

    {{-- Month and summary --}}
    <div class="rounded-lg bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-center gap-3">
            <button type="button" wire:click="shiftMonth(-1)" data-no-busy class="rounded-md border border-gray-200 p-2 text-gray-600 hover:bg-gray-50" aria-label="Bulan sebelumnya">
                <x-icon name="collapse" class="h-4 w-4" />
            </button>
            <input type="month" wire:model.live="month" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <button type="button" wire:click="shiftMonth(1)" data-no-busy class="rounded-md border border-gray-200 p-2 text-gray-600 hover:bg-gray-50" aria-label="Bulan berikutnya">
                <x-icon name="expand" class="h-4 w-4" />
            </button>
            <p class="ml-auto text-sm text-gray-500">Simpanan wajib: @rupiah($target) per anggota per bulan</p>
        </div>

        <div class="mt-5">
            <div class="flex items-baseline justify-between gap-4">
                <p class="text-sm text-gray-600"><strong class="text-gray-900">{{ $paidCount }} dari {{ $total }}</strong> anggota lunas untuk {{ $monthDate->isoFormat('MMMM YYYY') }}</p>
                <p class="text-sm text-gray-600">Terkumpul <strong class="text-gray-900">@rupiah($collected)</strong> dari @rupiah($targetTotal)</p>
            </div>
            <div class="mt-2 h-2 rounded-full bg-gray-100">
                <div class="h-2 rounded-full bg-green-600" style="width: {{ $targetTotal > 0 ? min(100, round($collected / $targetTotal * 100)) : 0 }}%"></div>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap gap-2 text-sm">
            <button type="button" wire:click="$set('filter', '')" data-no-busy
                    @class(['rounded-full border px-3 py-1', 'border-brand-300 bg-brand-50 text-brand-800' => $filter === '', 'border-gray-200 text-gray-600' => $filter !== ''])>Semua ({{ $total }})</button>
            @foreach ($labels as $key => [$label, $class])
                <button type="button" wire:click="$set('filter', '{{ $key }}')" data-no-busy
                        @class(['rounded-full border px-3 py-1', 'border-brand-300 bg-brand-50 text-brand-800' => $filter === $key, 'border-gray-200 text-gray-600' => $filter !== $key])>{{ $label }} ({{ $counts[$key] ?? 0 }})</button>
            @endforeach
        </div>
    </div>

    {{-- Members --}}
    <div class="rounded-lg bg-white p-5 shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-100 text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                        <th class="py-2 pr-4">Anggota</th>
                        <th class="py-2 pr-4">Status</th>
                        <th class="py-2 pr-4 text-right">Dibayar</th>
                        <th class="py-2 pr-4 text-right">Kurang</th>
                        <th class="py-2 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($rows as $row)
                        <tr wire:key="member-{{ $row->member->user_id }}">
                            <td class="py-3 pr-4">
                                <div class="font-medium text-gray-900">{{ $row->member->full_name }}</div>
                                <div class="text-xs text-gray-500">NRP {{ $row->member->nrp }}{{ $row->member->phone ? ' · ' . $row->member->phone : '' }}</div>
                            </td>
                            <td class="py-3 pr-4">
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $labels[$row->status][1] }}">{{ $labels[$row->status][0] }}</span>
                                @if ($row->pending > 0 && $row->status !== 'lunas')
                                    <span class="ml-1 text-xs text-gray-500">@rupiah($row->pending) diajukan</span>
                                @endif
                            </td>
                            <td class="py-3 pr-4 text-right tabular-nums">@rupiah($row->paid)</td>
                            <td class="py-3 pr-4 text-right tabular-nums">
                                @if ($row->short > 0)
                                    @rupiah($row->short)
                                @else
                                    -
                                @endif
                            </td>
                            <td class="py-3 text-right whitespace-nowrap">
                                @if ($row->status === 'menunggu')
                                    <a href="{{ route('koperasi.simpanan') }}" class="font-medium text-brand-700 hover:underline">Setujui pengajuan</a>
                                @elseif ($row->short > 0)
                                    @php($wa = \App\Livewire\SimpananWajib::reminder($row, $monthDate))
                                    @if ($wa)
                                        <a href="{{ $wa }}" target="_blank" rel="noopener" class="font-medium text-green-700 hover:underline">Ingatkan via WhatsApp</a>
                                    @else
                                        <span class="text-xs text-gray-400">Tanpa nomor HP</span>
                                    @endif
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-gray-500">Tidak ada anggota dengan status ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
