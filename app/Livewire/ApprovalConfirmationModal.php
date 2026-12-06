<?php

namespace App\Livewire;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Models\Pinjaman;
use App\Models\User;
use App\Models\Angsuran;
use Illuminate\Support\Facades\DB;

class ApprovalConfirmationModal extends Component
{
    // Rendered in the app layout on every page, so check access on every request,
    // not only when the page that opens this modal is loaded.
    public function boot(): void
    {
        abort_unless(auth()->user()?->can('edit pinjaman'), 403);
    }

    public $isOpen = false;
    public $pinjamanId;
    public $pinjaman;

    #[On('openApprovalModal')]
    public function openModal($pinjamanId)
    {
        $this->pinjamanId = $pinjamanId;
        $this->pinjaman = Pinjaman::with('user')->find($pinjamanId);
        $this->isOpen = true;
    }

    public function closeModal()
    {
        $this->isOpen = false;
        $this->pinjaman = null;
        $this->pinjamanId = null;
    }

    public function approve()
    {
        // Status change, disbursement and schedule are saved together or not at all.
        // The row lock stops a double click from disbursing the loan twice.
        $error = DB::transaction(function () {
            $pinjaman = Pinjaman::whereKey($this->pinjamanId)->lockForUpdate()->first();
            if (!$pinjaman) {
                return 'Pinjaman tidak ditemukan.';
            }
            if ($pinjaman->status !== 'pending') {
                return 'Pinjaman ini tidak bisa disetujui.';
            }

            $pinjaman->status = 'active';
            $pinjaman->loan_date = now();
            $pinjaman->save();

            $user = $pinjaman->user;
            $user->ensureMemberWallets();
            $user->getWallet('simpanan')->deposit((int) round($pinjaman->loan_amount), [
                'description' => 'Pencairan Pinjaman: ' . $pinjaman->loan_purpose,
                'reference_id' => $pinjaman->pinjaman_id,
            ]);

            $this->generateAngsuranSchedule($pinjaman);
            $pinjaman->recalculateRemainingBalance();
            \App\Support\Audit::log('pinjaman.disetujui', 'Menyetujui dan mencairkan pinjaman #' . $pinjaman->pinjaman_id . ' Rp ' . number_format((float) $pinjaman->loan_amount, 0, ',', '.') . ' untuk ' . $user->full_name, $pinjaman);

            return null;
        });

        if ($error) {
            session()->flash('error', $error);
            $this->closeModal();
            return;
        }

        session()->flash('message', 'Pinjaman berhasil disetujui.');
        
        $this->closeModal();
        $this->dispatch('loanApproved');
    }

    private function calculateMonthlyPayment($principal, $interest_rate, $months)
    {
        $rate = $interest_rate / 100 / 12;
        if ($rate > 0) {
            return $principal * ($rate * pow(1 + $rate, $months)) / (pow(1 + $rate, $months) - 1);
        }
        return $principal / $months;
    }

    private function generateAngsuranSchedule($pinjaman)
    {
        Angsuran::where('pinjaman_id', $pinjaman->pinjaman_id)->delete();
        $months = (int) $pinjaman->tenor_months;
        $monthlyPayment = $this->calculateMonthlyPayment($pinjaman->loan_amount, $pinjaman->interest_rate, $months);

        // Whole rupiah, since wallet balances have no cents. The last installment takes
        // the rounding difference so the schedule adds up to the rounded total.
        $total = (int) round($monthlyPayment * $months);
        $regular = (int) round($monthlyPayment);

        $loanDate = \Carbon\Carbon::parse($pinjaman->loan_date);
        for ($i = 1; $i <= $months; $i++) {
            // Counted from the loan date each time, without overflow: a loan on 31 Jan is
            // due 28/29 Feb, then back to 31 Mar (not stuck on the 28th, not 3 Mar).
            $dueDate = $loanDate->copy()->addMonthsNoOverflow($i);
            Angsuran::create([
                'pinjaman_id' => $pinjaman->pinjaman_id,
                'amount' => $i < $months ? $regular : $total - $regular * ($months - 1),
                'due_date' => $dueDate->format('Y-m-d'),
                'status' => 'pending',
            ]);
        }
    }

    public function render()
    {
        return view('livewire.approval-confirmation-modal');
    }
}
