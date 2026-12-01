<?php

namespace App\Livewire;

use Livewire\Component;

use App\Models\Pinjaman;
use App\Models\Angsuran;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class MyAngsuran extends Component
{
    public $pinjaman_id;
    public ?Pinjaman $pinjaman = null;
    // Display only: the amount actually paid is read from the database in confirmPayAngsuran().
    public $amount;
    public $loans;
    public $installments;

    protected $listeners = ['paymentConfirmed' => 'confirmPayAngsuran'];

    public function mount()
    {
        $this->loadLoans();
        $this->installments = collect();
    }

    private function loadLoans(): void
    {
        $this->loans = Pinjaman::where('user_id', Auth::id())
            ->where('status', 'active')
            ->get();
    }

    /** The member's own active loan, or null. */
    private function ownLoan($pinjamanId, bool $lock = false): ?Pinjaman
    {
        return Pinjaman::where('user_id', Auth::id())
            ->where('status', 'active')
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->find($pinjamanId);
    }

    /** Whole rupiah due for an installment (wallet balances have no cents); rounded up so it never underpays. */
    private static function amountDue(Angsuran $installment): int
    {
        return (int) ceil(round((float) $installment->amount + (float) $installment->denda, 2));
    }

    public function updatedPinjamanId($pinjaman_id)
    {
        $this->pinjaman = $pinjaman_id ? $this->ownLoan($pinjaman_id) : null;

        if (!$this->pinjaman) {
            $this->pinjaman_id = null;
            $this->installments = collect();
            $this->amount = null;
            return;
        }

        $this->installments = $this->pinjaman->angsuran()->orderBy('due_date')->get();
        $next = $this->installments->first(fn ($a) => in_array($a->status, ['pending', 'overdue'], true));
        $this->amount = $next ? self::amountDue($next) : 0;
    }

    public function payAngsuran()
    {
        $this->authorize('pay angsuran');

        $this->validate([
            'pinjaman_id' => ['required', Rule::exists('pinjaman', 'pinjaman_id')->where('user_id', Auth::id())->where('status', 'active')],
        ]);

        $this->updatedPinjamanId($this->pinjaman_id);
        $this->dispatch('openPayAngsuranModal', pinjaman_id: $this->pinjaman_id, amount: $this->amount);
    }

    /**
     * Pay the next pending installment of the member's own loan from their savings.
     * Everything comes from the database; the loan and installment rows are locked
     * so a double click cannot pay the same installment twice.
     */
    public function confirmPayAngsuran()
    {
        $this->authorize('pay angsuran');

        try {
            $paid = DB::transaction(function () {
                $user = Auth::user();
                $loan = $this->ownLoan($this->pinjaman_id, lock: true);
                if (!$loan) {
                    throw new RuntimeException('Pinjaman tidak ditemukan atau sudah lunas.');
                }

                $installment = $loan->angsuran()
                    ->unpaid()
                    ->orderBy('due_date')
                    ->lockForUpdate()
                    ->first();
                if (!$installment) {
                    throw new RuntimeException('Tidak ada angsuran yang perlu dibayar saat ini.');
                }

                $amount = self::amountDue($installment);
                $simpananWallet = $user->getWallet('simpanan');
                if (!$simpananWallet || $simpananWallet->balance < $amount) {
                    throw new RuntimeException('Saldo di wallet simpanan tidak mencukupi.');
                }

                $koperasiUser = User::where('username', 'koperasi')->first();
                if (!$koperasiUser) {
                    throw new RuntimeException('Akun koperasi belum disiapkan. Hubungi admin.');
                }
                $koperasiWallet = $koperasiUser->getWallet('utama')
                    ?? $koperasiUser->createWallet(['name' => 'Utama', 'slug' => 'utama']);

                $simpananWallet->transfer($koperasiWallet, $amount, [
                    'description' => 'Pembayaran Angsuran Pinjaman #' . $loan->pinjaman_id,
                    'reference_id' => $installment->angsuran_id,
                ]);

                $installment->forceFill([
                    'status' => 'paid',
                    'paid_date' => now(),
                    'payment_date' => now(),
                ])->save();

                $loan->recalculateRemainingBalance();

                return $amount;
            });

            session()->flash('message', 'Pembayaran angsuran Rp ' . number_format($paid, 0, ',', '.') . ' berhasil.');
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        }

        $this->loadLoans();
        $this->updatedPinjamanId($this->pinjaman_id);
    }

    public function render()
    {
        return view('livewire.my-angsuran');
    }
}
