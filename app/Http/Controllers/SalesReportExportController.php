<?php

namespace App\Http\Controllers;

use App\Support\SalesReport;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * CSV of every completed sale line in a date range, for Excel. Uses ";" as separator and a
 * UTF-8 BOM, which Excel with Indonesian regional settings opens correctly.
 */
class SalesReportExportController extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'dari' => ['required', 'date'],
            'sampai' => ['required', 'date', 'after_or_equal:dari'],
            'lokasi' => ['nullable', 'integer'],
        ]);

        $report = new SalesReport(Carbon::parse($data['dari']), Carbon::parse($data['sampai']), $data['lokasi'] ?? null);
        $filename = "penjualan_{$data['dari']}_sd_{$data['sampai']}.csv";

        return response()->streamDownload(function () use ($report) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tanggal', 'Jam', 'No Transaksi', 'Kasir', 'Lokasi', 'Metode', 'Kode Produk', 'Produk',
                'Qty', 'Harga Satuan', 'Subtotal', 'Harga Pokok Satuan', 'Laba Kotor'], ';');

            foreach ($report->exportLines() as $l) {
                $cost = (float) ($l->average_price ?? 0);
                fputcsv($out, [
                    $l->transaction_date, substr((string) $l->transaction_time, 0, 5), $l->transaction_number, $l->cashier,
                    $l->location_name, $l->payment_method === 'wallet' ? 'Wallet' : 'Tunai', $l->product_code, $l->product_name,
                    (int) $l->quantity, (int) round($l->selling_price), (int) round($l->total_price),
                    (int) round($cost), (int) round($l->total_price - $cost * $l->quantity),
                ], ';');
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
