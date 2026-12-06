<?php

namespace App\Actions;

use App\Models\SalesTransaction;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Cancel a completed POS sale: give the stock back, refund a wallet payment and take a
 * cash sale out of the shift total. All or nothing, and only once: the sale row is locked,
 * so a double click cannot restore stock or refund the customer twice.
 *
 * Used by both transaction history screens (Report\TransactionHistory and the POS F7 list).
 */
class VoidSale
{
    public static function handle(int $transactionId, User $by): SalesTransaction
    {
        abort_unless($by->can('void sales'), 403);

        return DB::transaction(function () use ($transactionId, $by) {
            $sale = SalesTransaction::with(['details', 'customer', 'cashDrawer'])
                ->whereKey($transactionId)->lockForUpdate()->first();

            if (!$sale) {
                throw new RuntimeException('Transaksi tidak ditemukan.');
            }
            if ($sale->status !== 'completed') {
                throw new RuntimeException('Transaksi ini sudah dibatalkan sebelumnya.');
            }

            $sale->update(['status' => 'voided']);
            $locationId = $sale->cashDrawer?->location_id;

            foreach ($sale->details as $detail) {
                $stock = Stock::where('product_id', $detail->product_id)->where('location_id', $locationId)->lockForUpdate()->first()
                    ?? Stock::create(['product_id' => $detail->product_id, 'location_id' => $locationId, 'current_stock' => 0, 'last_updated' => now()]);
                $stock->increment('current_stock', $detail->quantity);

                StockMovement::create([
                    'product_id' => $detail->product_id,
                    'location_id' => $locationId,
                    'movement_type' => 'in',
                    'quantity' => $detail->quantity,
                    'average_price' => $detail->average_price,
                    'reference_type' => 'void_sales',
                    'reference_id' => $sale->transaction_id,
                    'movement_date' => today(),
                    'created_by' => $by->user_id,
                ]);
            }

            if ($sale->payment_method === 'cash' && $sale->cashDrawer) {
                $sale->cashDrawer->decrement('total_sales', $sale->total_amount);
            }

            if ($sale->payment_method === 'wallet' && $sale->customer) {
                $sale->customer->ensureMemberWallets();
                $sale->customer->getWallet('simpanan')->deposit((int) round($sale->total_amount), [
                    'description' => 'Pembatalan pembelian di POS',
                    'reference_id' => $sale->transaction_id,
                ]);
            }

            \App\Support\Audit::log('penjualan.dibatalkan', 'Membatalkan transaksi ' . $sale->transaction_number . ' Rp ' . number_format((float) $sale->total_amount, 0, ',', '.') . ' (' . $sale->payment_method . ')', $sale, null, $by->user_id);

            return $sale;
        });
    }
}
