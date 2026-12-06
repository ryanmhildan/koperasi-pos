<div class="p-6">
    <div class="bg-white shadow-md rounded-lg p-6">
        <div class="mb-4">
            <div>
                <p class="text-sm text-gray-600">Total Saldo Simpanan</p>
                <p class="text-2xl font-bold text-green-600">@rupiah($wallet?->balance ?? 0)</p>
            </div>
        </div>

        @if (session()->has('message'))
            <div class="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg" role="alert">{{ session('message') }}</div>
        @endif

        <!-- Deposit request: the balance changes only after an admin approves -->
        <form wire:submit.prevent="requestDeposit" class="mb-6 p-4 bg-gray-50 rounded-lg">
            <h3 class="text-lg font-semibold">Ajukan Setoran Simpanan</h3>
            <p class="text-sm text-gray-600 mb-3">Serahkan uangnya ke pengurus koperasi. Saldo bertambah setelah admin menyetujui pengajuan ini.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div>
                    <label for="kind" class="block text-sm font-medium text-gray-700">Jenis simpanan</label>
                    <select wire:model.live="kind" id="kind" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        @foreach (\App\Support\Simpanan::KINDS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('kind') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
                @if ($kind === 'wajib')
                    <div>
                        <label for="period" class="block text-sm font-medium text-gray-700">Untuk bulan</label>
                        <input wire:model="period" type="month" id="period" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        @error('period') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                    </div>
                @endif
                <div>
                    <label for="amount" class="block text-sm font-medium text-gray-700">Jumlah (Rp)</label>
                    <x-money-input wire:model="amount" id="amount" class="mt-1 sm:text-sm" placeholder="Minimal 10.000" />
                    @error('amount') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="description" class="block text-sm font-medium text-gray-700">Catatan (opsional)</label>
                    <input wire:model="description" type="text" id="description" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                    @error('description') <span class="text-red-500 text-xs">{{ $message }}</span> @enderror
                </div>
                <div class="flex items-end">
                    <button type="submit" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
                        Ajukan Setoran
                    </button>
                </div>
            </div>
        </form>

        @if ($requests->isNotEmpty())
            <h3 class="text-lg font-semibold mb-2">Pengajuan Setoran</h3>
            <div class="overflow-x-auto mb-6">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jenis</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach ($requests as $request)
                            <tr wire:key="deposit-request-{{ $request->deposit_request_id }}">
                                <td class="px-6 py-4 whitespace-nowrap">{{ $request->created_at->isoFormat('D MMM YYYY, HH:mm') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap">@rupiah($request->amount)</td>
                                <td class="px-6 py-4">
                                    {{ \App\Support\Simpanan::label($request->kind) }}{{ $request->kind === 'wajib' && $request->period ? ' ' . $request->period->isoFormat('MMMM YYYY') : '' }}
                                    @if ($request->notes)<span class="text-gray-500">· {{ $request->notes }}</span>@endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($request->status === 'pending')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">Menunggu</span>
                                    @elseif ($request->status === 'approved')
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Disetujui</span>
                                    @else
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Ditolak</span>
                                        <span class="text-xs text-gray-500">{{ $request->reject_reason }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <!-- Simpanan Table -->
        <h3 class="text-lg font-semibold mb-2">Riwayat Transaksi Simpanan</h3>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tanggal</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipe</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Jumlah</th>
                        <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Deskripsi</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $transaction->created_at->isoFormat('D MMM YYYY, HH:mm') }}</td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $transaction->type === 'deposit' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ __(ucfirst($transaction->type)) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">@rupiahSigned($transaction->amount)</td>
                            <td class="px-6 py-4 whitespace-nowrap">{{ $transaction->meta['description'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-4 whitespace-nowrap text-center text-gray-500">Belum ada data simpanan.</td>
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