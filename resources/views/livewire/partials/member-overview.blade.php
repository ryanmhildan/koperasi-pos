{{-- A member's money at a glance. Expects $overview from App\Support\MemberOverview::for(). --}}
<div class="grid grid-cols-1 gap-4 md:grid-cols-3">
    <a href="{{ route('me.simpanan') }}" class="rounded-lg bg-white p-5 shadow-sm transition hover:shadow-md">
        <p class="text-sm text-gray-500">Saldo simpanan</p>
        <p class="mt-1 text-2xl font-bold text-green-700">@rupiah($overview['savings'])</p>
        <p class="mt-2 text-xs text-gray-500">Bisa dipakai belanja di kasir atau dicairkan.</p>
    </a>

    <a href="{{ route('me.pinjaman') }}" class="rounded-lg bg-white p-5 shadow-sm transition hover:shadow-md">
        <p class="text-sm text-gray-500">Sisa pinjaman</p>
        <p class="mt-1 text-2xl font-bold text-gray-900">@rupiah($overview['loanRemaining'])</p>
        <p class="mt-2 text-xs text-gray-500">
            {{ $overview['activeLoans'] ? $overview['activeLoans'] . ' pinjaman aktif, termasuk bunga.' : 'Tidak ada pinjaman aktif.' }}
        </p>
    </a>

    @php($late = $overview['next']['overdue'] ?? false)
    @php($soon = $overview['next']['dueSoon'] ?? false)
    <a href="{{ route('me.angsuran') }}" @class([
        'rounded-lg p-5 shadow-sm transition hover:shadow-md',
        'bg-red-50 ring-1 ring-red-200' => $late,
        'bg-yellow-50 ring-1 ring-yellow-200' => $soon,
        'bg-white' => !$late && !$soon,
    ])>
        <p class="text-sm text-gray-500">Angsuran berikutnya</p>
        @if ($overview['next'])
            <p class="mt-1 text-2xl font-bold text-gray-900">@rupiah($overview['next']['amount'])</p>
            <p @class(['mt-2 text-xs', 'font-semibold text-red-700' => $late, 'font-semibold text-yellow-800' => $soon, 'text-gray-500' => !$late && !$soon])>
                @if ($late)
                    Terlambat, jatuh tempo {{ $overview['next']['due']->isoFormat('D MMMM YYYY') }}. Bayar sekarang agar tidak menumpuk.
                @elseif ($soon)
                    Jatuh tempo {{ $overview['next']['due']->isoFormat('D MMMM YYYY') }} ({{ $overview['next']['due']->isToday() ? 'hari ini' : 'dalam ' . today()->diffInDays($overview['next']['due']) . ' hari' }}).
                @else
                    Jatuh tempo {{ $overview['next']['due']->isoFormat('D MMMM YYYY') }}
                @endif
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
        @php($wajib = $overview['wajib'])
        <p class="mt-3 flex items-center justify-between gap-2 text-sm">
            <span class="text-gray-700">Simpanan wajib {{ $wajib['month']->isoFormat('MMMM') }}</span>
            @switch($wajib['status'])
                @case('lunas')
                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Lunas</span>
                    @break
                @case('menunggu')
                    <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800">Menunggu persetujuan</span>
                    @break
                @default
                    <a href="{{ route('me.simpanan') }}" class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800 hover:bg-red-200">Kurang @rupiah($wajib['short'])</a>
            @endswitch
        </p>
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
                        {{ $tx->amount > 0 ? '+' : '−' }} @rupiah(abs($tx->amount))
                    </span>
                </li>
            @empty
                <li class="py-2 text-sm text-gray-500">Belum ada transaksi.</li>
            @endforelse
        </ul>
    </div>
</div>
