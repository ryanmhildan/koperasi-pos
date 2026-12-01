{{-- A member's money at a glance. Expects $overview from App\Support\MemberOverview::for(). --}}
<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <a href="{{ route('me.simpanan') }}" class="rounded-lg bg-white p-5 shadow-sm transition hover:shadow-md">
        <p class="text-sm text-gray-500">Saldo simpanan</p>
        <p class="mt-1 text-2xl font-bold text-green-700">Rp {{ number_format($overview['savings'], 0, ',', '.') }}</p>
        <p class="mt-2 text-xs text-gray-500">Bisa dipakai belanja di kasir atau dicairkan.</p>
    </a>

    <a href="{{ route('me.pinjaman') }}" class="rounded-lg bg-white p-5 shadow-sm transition hover:shadow-md">
        <p class="text-sm text-gray-500">Sisa pinjaman</p>
        <p class="mt-1 text-2xl font-bold text-gray-900">Rp {{ number_format($overview['loanRemaining'], 0, ',', '.') }}</p>
        <p class="mt-2 text-xs text-gray-500">
            {{ $overview['activeLoans'] ? $overview['activeLoans'] . ' pinjaman aktif, termasuk bunga.' : 'Tidak ada pinjaman aktif.' }}
        </p>
    </a>

    <a href="{{ route('me.angsuran') }}" @class([
        'rounded-lg p-5 shadow-sm transition hover:shadow-md',
        'bg-red-50 ring-1 ring-red-200' => $overview['next']['overdue'] ?? false,
        'bg-white' => !($overview['next']['overdue'] ?? false),
    ])>
        <p class="text-sm text-gray-500">Angsuran berikutnya</p>
        @if ($overview['next'])
            <p class="mt-1 text-2xl font-bold text-gray-900">Rp {{ number_format($overview['next']['amount'], 0, ',', '.') }}</p>
            <p @class(['mt-2 text-xs', 'font-semibold text-red-700' => $overview['next']['overdue'], 'text-gray-500' => !$overview['next']['overdue']])>
                {{ $overview['next']['overdue'] ? 'Terlambat, jatuh tempo' : 'Jatuh tempo' }} {{ $overview['next']['due']->isoFormat('D MMMM YYYY') }}
            </p>
        @else
            <p class="mt-1 text-2xl font-bold text-gray-400">-</p>
            <p class="mt-2 text-xs text-gray-500">Tidak ada angsuran yang harus dibayar.</p>
        @endif
    </a>
</div>

<div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
    <div class="rounded-lg bg-white p-5 shadow-sm">
        <h3 class="font-semibold text-gray-900">Pengajuan Anda</h3>
        @forelse ($overview['pending'] as $label => $count)
            <p class="mt-3 flex items-center justify-between text-sm">
                <span class="text-gray-700">{{ $label }}</span>
                <span class="rounded-full bg-yellow-100 px-2 py-0.5 text-xs font-semibold text-yellow-800">{{ $count }} menunggu</span>
            </p>
        @empty
            <p class="mt-3 text-sm text-gray-500">Tidak ada pengajuan yang sedang menunggu.</p>
        @endforelse
        <div class="mt-4 flex flex-wrap gap-2 text-sm">
            <a href="{{ route('me.simpanan') }}" class="font-medium text-brand-700 hover:underline">Ajukan setoran</a>
            <span class="text-gray-300">·</span>
            <a href="{{ route('me.cashout') }}" class="font-medium text-brand-700 hover:underline">Ajukan pencairan</a>
        </div>
    </div>

    <div class="rounded-lg bg-white p-5 shadow-sm lg:col-span-2">
        <div class="flex items-center justify-between">
            <h3 class="font-semibold text-gray-900">Transaksi simpanan terakhir</h3>
            @if (Route::has('me.wallet-history'))
                <a href="{{ route('me.wallet-history') }}" class="text-sm font-medium text-brand-700 hover:underline">Lihat semua</a>
            @endif
        </div>
        <ul class="mt-3 divide-y divide-gray-100">
            @forelse ($overview['recent'] as $tx)
                <li class="flex items-center justify-between gap-4 py-2 text-sm">
                    <span class="min-w-0">
                        <span class="block truncate text-gray-800">{{ $tx->meta['description'] ?? ($tx->type === 'deposit' ? 'Setoran' : 'Penarikan') }}</span>
                        <span class="block text-xs text-gray-500">{{ $tx->created_at->isoFormat('D MMM YYYY, HH:mm') }}</span>
                    </span>
                    <span @class(['shrink-0 font-semibold tabular-nums', 'text-green-700' => $tx->amount > 0, 'text-gray-900' => $tx->amount <= 0])>
                        {{ $tx->amount > 0 ? '+' : '−' }} Rp {{ number_format(abs($tx->amount), 0, ',', '.') }}
                    </span>
                </li>
            @empty
                <li class="py-2 text-sm text-gray-500">Belum ada transaksi.</li>
            @endforelse
        </ul>
    </div>
</div>
