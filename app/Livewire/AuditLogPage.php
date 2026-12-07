<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Read-only view of the audit log for admins. */
class AuditLogPage extends Component
{
    use WithPagination;

    /** Group => action prefixes it covers. */
    public const GROUPS = [
        'auth' => ['Login', ['auth.']],
        'akses' => ['Pengguna & akses', ['pengguna.', 'user.', 'role.']],
        'keuangan' => ['Keuangan', ['simpanan.', 'pencairan.', 'pinjaman.', 'angsuran.', 'kas.']],
        'penjualan' => ['Penjualan', ['penjualan.']],
        'stok' => ['Stok & data master', ['stok.', 'product.', 'selling_price.', 'category.', 'unit.', 'location.']],
    ];

    #[Url(as: 'dari')]
    public string $from = '';
    #[Url(as: 'sampai')]
    public string $to = '';
    #[Url(as: 'oleh')]
    public string $userId = '';
    #[Url(as: 'jenis')]
    public string $group = '';
    #[Url(as: 'cari')]
    public string $search = '';

    public function mount(): void
    {
        $this->from = $this->from ?: today()->subDays(30)->toDateString();
        $this->to = $this->to ?: today()->toDateString();
    }

    public function updating($field): void
    {
        if (in_array($field, ['from', 'to', 'userId', 'group', 'search'], true)) {
            $this->resetPage();
        }
    }

    private function date(string $value, Carbon $fallback): Carbon
    {
        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return $fallback;
        }
    }

    public function render()
    {
        $from = $this->date($this->from, today()->subDays(30))->startOfDay();
        $to = $this->date($this->to, today())->endOfDay();

        $logs = AuditLog::with('user')
            ->whereBetween('created_at', [$from, $to])
            ->when($this->userId !== '', fn ($q) => $q->where('user_id', (int) $this->userId))
            ->when(isset(self::GROUPS[$this->group]), fn ($q) => $q->where(function ($q) {
                foreach (self::GROUPS[$this->group][1] as $prefix) {
                    $q->orWhere('action', 'like', $prefix . '%');
                }
            }))
            ->when($this->search !== '', fn ($q) => $q->where('description', 'ilike', '%' . $this->search . '%'))
            ->latest('created_at')->latest('audit_id')
            ->paginate(25);

        return view('livewire.audit-log-page', [
            'logs' => $logs,
            'users' => User::whereIn('user_id', AuditLog::query()->whereNotNull('user_id')->distinct()->pluck('user_id'))->orderBy('full_name')->get(),
            'groups' => collect(self::GROUPS)->map(fn ($g) => $g[0]),
        ])->layout('layouts.app');
    }

    /** Readable value for the old/new columns. */
    public static function show($value): string
    {
        return match (true) {
            $value === null => '—',
            is_bool($value) => $value ? 'ya' : 'tidak',
            is_array($value) => implode(', ', array_map(fn ($v) => is_scalar($v) || $v === null ? (string) $v : json_encode($v), $value)) ?: '—',
            default => (string) $value,
        };
    }
}
