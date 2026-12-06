<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Bavix\Wallet\Interfaces\Wallet;
use Livewire\WithPagination;
use Illuminate\Pagination\LengthAwarePaginator;

class KoperasiDashboard extends Component
{
    use WithPagination;

    public $totalKoperasiBalance;
    protected $paginationTheme = 'tailwind';

    // Deposit properties
    public $depositAmount;
    public $depositDescription;

    // Withdraw properties
    public $withdrawAmount;
    public $withdrawDescription;

    protected $listeners = ['transactionConfirmed' => 'handleTransaction'];

    protected function rules()
    {
        return [
            'depositAmount' => 'required|integer|min:1|max:1000000000',
            'depositDescription' => 'required|string|max:255',
            'withdrawAmount' => 'required|integer|min:1|max:1000000000',
            'withdrawDescription' => 'required|string|max:255',
        ];
    }
    
    public function mount()
    {
        $this->refreshBalance();
    }

    private function refreshBalance()
    {
        $koperasiWallet = $this->getKoperasiWallet();
        $this->totalKoperasiBalance = $koperasiWallet ? $koperasiWallet->balance : 0;
    }

    private function getKoperasiWallet(): ?Wallet
    {
        $koperasiUser = User::where('username', 'koperasi')->first();
        if ($koperasiUser) {
            return $koperasiUser->getWallet('utama');
        }
        return null;
    }

    public function confirmDeposit()
    {
        $this->validate([
            'depositAmount' => 'required|integer|min:1|max:1000000000',
            'depositDescription' => 'required|string|max:255',
        ]);
        $this->dispatch('openKoperasiTransactionModal', 
            action: 'deposit', 
            amount: $this->depositAmount, 
            description: $this->depositDescription
        );
    }

    public function confirmWithdraw()
    {
        $this->validate([
            'withdrawAmount' => 'required|integer|min:1|max:1000000000',
            'withdrawDescription' => 'required|string|max:255',
        ]);
        $this->dispatch('openKoperasiTransactionModal', 
            action: 'withdraw', 
            amount: $this->withdrawAmount, 
            description: $this->withdrawDescription
        );
    }

    public function handleTransaction($action)
    {
        $this->moveKoperasiCash($action === 'withdraw' ? 'withdraw' : 'deposit');
    }

    // Kept for the existing buttons/listeners; both go through moveKoperasiCash().
    public function executeDeposit()
    {
        $this->moveKoperasiCash('deposit');
    }

    public function executeWithdraw()
    {
        $this->moveKoperasiCash('withdraw');
    }

    /**
     * Put money into, or take it out of, the koperasi's main wallet. These methods can be
     * called straight from the browser, so access and input are checked again here, and the
     * wallet row is locked so two withdrawals cannot both pass the balance check.
     */
    private function moveKoperasiCash(string $type): void
    {
        $this->authorize('view koperasi dashboard');

        $amountField = $type . 'Amount';
        $descriptionField = $type . 'Description';
        $data = $this->validate([
            $amountField => 'required|integer|min:1|max:1000000000',
            $descriptionField => 'required|string|max:255',
        ]);

        try {
            DB::transaction(function () use ($type, $data, $amountField, $descriptionField) {
                $wallet = $this->getKoperasiWallet();
                if (!$wallet) {
                    throw new \RuntimeException('Wallet utama koperasi belum disiapkan.');
                }
                $wallet = $wallet::whereKey($wallet->getKey())->lockForUpdate()->first();

                $amount = (int) $data[$amountField];
                if ($type === 'withdraw' && $wallet->balance < $amount) {
                    throw new \RuntimeException('Saldo kas koperasi tidak mencukupi.');
                }

                $meta = [
                    'description' => $data[$descriptionField],
                    'action_by_user_id' => Auth::id(),
                    'action_by_user_name' => Auth::user()->full_name,
                ];
                $type === 'deposit' ? $wallet->deposit($amount, $meta) : $wallet->withdraw($amount, $meta);
                \App\Support\Audit::log('kas.' . ($type === 'deposit' ? 'setor' : 'tarik'), ($type === 'deposit' ? 'Menyetor ke' : 'Menarik dari') . ' kas koperasi Rp ' . number_format((float) $amount, 0, ',', '.') . ': ' . $meta['description']);
            });

            session()->flash('message', $type === 'deposit' ? 'Setoran ke kas koperasi tercatat.' : 'Penarikan dari kas koperasi tercatat.');
            $this->reset([$amountField, $descriptionField]);
        } catch (\RuntimeException $e) {
            session()->flash('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            session()->flash('error', 'Transaksi kas gagal, tidak ada data yang tersimpan. Coba lagi.');
        }

        $this->refreshBalance();
    }

    public function render()
    {
        // Empty paginator (not a plain collection) so the view can still call ->links()
        $transactions = new LengthAwarePaginator([], 0, 10);
        $koperasiWallet = $this->getKoperasiWallet();
        if ($koperasiWallet) {
            $transactions = $koperasiWallet->transactions()->latest()->paginate(10);
        }

        return view('livewire.koperasi-dashboard', [
            'transactions' => $transactions
        ]);
    }
}
