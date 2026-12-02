<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    @foreach ([
        ['rows' => $late, 'title' => 'Terlambat', 'empty' => 'Tidak ada angsuran yang terlambat.', 'tone' => 'red'],
        ['rows' => $soon, 'title' => 'Jatuh tempo ' . \App\Livewire\OverdueInstallments::DUE_SOON_DAYS . ' hari ke depan', 'empty' => 'Tidak ada angsuran yang jatuh tempo minggu ini.', 'tone' => 'yellow'],
    ] as $group)
        <section class="rounded-lg bg-white p-5 shadow-sm">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gray-900">{{ $group['title'] }}</h3>
                <span @class([
                    'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                    'bg-red-100 text-red-800' => $group['tone'] === 'red' && $group['rows']->isNotEmpty(),
                    'bg-yellow-100 text-yellow-800' => $group['tone'] === 'yellow' && $group['rows']->isNotEmpty(),
                    'bg-gray-100 text-gray-500' => $group['rows']->isEmpty(),
                ])>{{ $group['rows']->count() }} angsuran · @rupiah($group['rows']->sum('amount'))</span>
            </div>

            <div class="overflow-x-auto">
                <table class="mt-3 min-w-full divide-y divide-gray-100 text-sm">
                    <thead>
                        <tr class="text-left text-xs uppercase tracking-wider text-gray-500">
                            <th class="py-2 pr-4">Anggota</th>
                            <th class="py-2 pr-4">Pinjaman</th>
                            <th class="py-2 pr-4">Jatuh tempo</th>
                            <th class="py-2 pr-4 text-right">Jumlah</th>
                            <th class="py-2 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($group['rows'] as $row)
                            <tr wire:key="installment-{{ $row->installment->angsuran_id }}">
                                <td class="py-3 pr-4">
                                    <div class="font-medium text-gray-900">{{ $row->member->full_name }}</div>
                                    <div class="text-xs text-gray-500">NRP {{ $row->member->nrp }}{{ $row->member->phone ? ' · ' . $row->member->phone : '' }}</div>
                                </td>
                                <td class="py-3 pr-4">#{{ $row->installment->pinjaman_id }}</td>
                                <td class="py-3 pr-4 whitespace-nowrap">
                                    {{ $row->installment->due_date->isoFormat('D MMM YYYY') }}
                                    @if ($row->daysLate > 0)
                                        <span class="ml-1 rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800">{{ $row->daysLate }} hari</span>
                                    @endif
                                </td>
                                <td class="py-3 pr-4 text-right tabular-nums">@rupiah($row->amount)</td>
                                <td class="py-3 text-right whitespace-nowrap">
                                    @if ($row->whatsapp)
                                        <a href="{{ $row->whatsapp }}" target="_blank" rel="noopener"
                                           class="mr-3 font-medium text-green-700 hover:underline">Ingatkan via WhatsApp</a>
                                    @else
                                        <span class="mr-3 text-xs text-gray-400" title="Nomor HP anggota belum diisi">Tanpa nomor HP</span>
                                    @endif
                                    <a href="{{ route('koperasi.angsuran', $row->installment->pinjaman_id) }}" class="font-medium text-brand-700 hover:underline">Jadwal</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-6 text-center text-gray-500">{{ $group['empty'] }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endforeach
</div>
