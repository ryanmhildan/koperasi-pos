<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-4">
    <div class="rounded-lg bg-white p-5 shadow-sm">
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <x-input-label for="from" value="Dari tanggal" />
                <x-text-input id="from" type="date" wire:model.live="from" class="mt-1 block w-full" />
            </div>
            <div>
                <x-input-label for="to" value="Sampai tanggal" />
                <x-text-input id="to" type="date" wire:model.live="to" class="mt-1 block w-full" />
            </div>
            <div>
                <x-input-label for="user" value="Oleh" />
                <select id="user" wire:model.live="userId" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua pengguna</option>
                    @foreach ($users as $u)
                        <option value="{{ $u->user_id }}">{{ $u->full_name }} ({{ $u->nrp }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="group" value="Jenis aktivitas" />
                <select id="group" wire:model.live="group" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Semua</option>
                    @foreach ($groups as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="search" value="Cari" />
                <x-text-input id="search" type="search" wire:model.live.debounce.400ms="search" class="mt-1 block w-full" placeholder="Nama, produk, NRP…" />
            </div>
        </div>
        <p class="mt-3 text-xs text-gray-500">Catatan ini hanya bisa dibaca: tidak ada yang bisa mengubah atau menghapusnya dari aplikasi.</p>
    </div>

    <div class="rounded-lg bg-white shadow-sm">
        <ul class="divide-y divide-gray-100">
            @forelse ($logs as $log)
                <li wire:key="audit-{{ $log->audit_id }}" class="px-5 py-3">
                    <details class="group">
                        <summary class="flex cursor-pointer list-none flex-wrap items-baseline gap-x-3 gap-y-1">
                            <span class="w-36 shrink-0 text-xs tabular-nums text-gray-500">{{ $log->created_at->isoFormat('D MMM YYYY, HH:mm:ss') }}</span>
                            <span class="w-40 shrink-0 truncate text-sm font-medium text-gray-900">{{ $log->user->full_name ?? 'Sistem' }}</span>
                            <span class="min-w-0 flex-1 text-sm text-gray-700">{{ $log->description }}</span>
                            <span class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-xs text-gray-500">{{ $log->action }}</span>
                            @if ($log->changes)
                                <span class="text-xs font-medium text-brand-700 group-open:hidden">Rincian</span>
                            @endif
                        </summary>
                        @if ($log->changes)
                            <div class="mt-3 overflow-x-auto rounded-md border border-gray-100 bg-gray-50 p-3 text-xs">
                                <table class="no-stack min-w-full">
                                    @foreach ($log->changes as $field => $value)
                                        <tr class="align-top">
                                            <td class="py-1 pr-4 font-mono text-gray-500">{{ $field }}</td>
                                            @if (is_array($value) && array_key_exists('old', $value) && array_key_exists('new', $value))
                                                <td class="py-1 pr-2 text-red-700 line-through">{{ \App\Livewire\AuditLogPage::show($value['old']) }}</td>
                                                <td class="py-1 pr-2 text-gray-400">→</td>
                                                <td class="py-1 text-green-800">{{ \App\Livewire\AuditLogPage::show($value['new']) }}</td>
                                            @elseif (is_array($value) && !array_is_list($value))
                                                <td class="py-1" colspan="3">
                                                    @foreach ($value as $k => $v)
                                                        <span class="mr-3 inline-block"><span class="text-gray-500">{{ $k }}:</span> {{ \App\Livewire\AuditLogPage::show($v) }}</span>
                                                    @endforeach
                                                </td>
                                            @else
                                                <td class="py-1" colspan="3">{{ \App\Livewire\AuditLogPage::show($value) }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                </table>
                            </div>
                        @endif
                        @if ($log->ip_address)
                            <p class="mt-2 text-xs text-gray-400">IP {{ $log->ip_address }}</p>
                        @endif
                    </details>
                </li>
            @empty
                <li class="px-5 py-8 text-center text-gray-500">Tidak ada aktivitas pada periode dan filter ini.</li>
            @endforelse
        </ul>
        <div class="border-t border-gray-100 px-5 py-3">{{ $logs->links() }}</div>
    </div>
</div>
