<div>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Riwayat Simpanan Anggota') }}
        </h2>
    </x-slot>
    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">

                    @if (session()->has('message'))
                        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                            <span class="block sm:inline">{{ session('message') }}</span>
                        </div>
                    @endif
                    
                    @if (session()->has('error'))
                        <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                            <span class="block sm:inline">{{ session('error') }}</span>
                        </div>
                    @endif

                    @if ($pendingRequests->isNotEmpty())
                        <div class="mb-6 border border-yellow-300 bg-yellow-50 rounded-lg p-4">
                            <h3 class="font-semibold text-gray-800">Pengajuan Setoran Menunggu ({{ $pendingRequests->count() }})</h3>
                            <p class="text-sm text-gray-600 mb-3">Setujui hanya setelah uangnya diterima. Saldo anggota bertambah saat disetujui.</p>
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-yellow-200 text-sm">
                                    <thead>
                                        <tr>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Anggota</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Diajukan</th>
                                            <th class="px-3 py-2 text-left text-xs font-medium text-gray-500 uppercase">Jenis</th>
                                            <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Jumlah</th>
                                            <th class="px-3 py-2 text-right text-xs font-medium text-gray-500 uppercase">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-yellow-100">
                                        @foreach ($pendingRequests as $request)
                                            <tr wire:key="pending-deposit-{{ $request->deposit_request_id }}">
                                                <td class="px-3 py-2">{{ $request->user->full_name }} <span class="text-gray-500">({{ $request->user->nrp }})</span></td>
                                                <td class="px-3 py-2 whitespace-nowrap">{{ $request->created_at->isoFormat('D MMM YYYY, HH:mm') }}</td>
                                                <td class="px-3 py-2">{{ \App\Support\Simpanan::label($request->kind) }}{{ $request->kind === 'wajib' && $request->period ? ' ' . $request->period->isoFormat('MMMM YYYY') : '' }}@if ($request->notes) <span class="text-gray-500">· {{ $request->notes }}</span>@endif</td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">@rupiah($request->amount)</td>
                                                <td class="px-3 py-2 text-right whitespace-nowrap">
                                                    <x-primary-button wire:click="approveDeposit({{ $request->deposit_request_id }})" wire:confirm="Setujui setoran @rupiah($request->amount) untuk {{ $request->user->full_name }}? Pastikan uangnya sudah diterima." wire:loading.attr="disabled">Setujui</x-primary-button>
                                                    <x-danger-button wire:click="rejectDeposit({{ $request->deposit_request_id }})" wire:confirm="Tolak pengajuan setoran ini?" wire:loading.attr="disabled">Tolak</x-danger-button>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    <div class="flex justify-between items-center mb-4">
                        <x-primary-button wire:click="create">
                            Tambah Simpanan
                        </x-primary-button>
                        <x-text-input wire:model.live.debounce.300ms="search" type="text" placeholder="Cari (Nama, NRP, Deskripsi)..." class="w-1/3" />
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Anggota</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deskripsi</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse ($transactions as $transaction)
                                    <tr>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($transaction->payable)
                                            <div class="text-sm font-medium text-gray-900">{{ $transaction->payable->full_name }}</div>
                                            <div class="text-sm text-gray-500">{{ $transaction->payable->nrp }}</div>
                                            @else
                                            <span class="text-gray-500">N/A</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $transaction->created_at->isoFormat('D MMM YYYY, HH:mm') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if($transaction->type === 'deposit')
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                                    Setoran
                                                </span>
                                            @else
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">
                                                    Penarikan
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">{{ $transaction->meta['description'] ?? '' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-right font-mono @if($transaction->type === 'deposit') text-green-600 @else text-red-600 @endif">
                                            {{ $transaction->type === 'deposit' ? '+' : '-' }} @rupiah(abs($transaction->amount))
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-6 py-4 whitespace-nowrap text-center text-gray-500">
                                            Tidak ada transaksi simpanan ditemukan.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $transactions->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    {{-- The confirmation modal for deletion is no longer needed as we are not deleting transactions --}}
</div>
