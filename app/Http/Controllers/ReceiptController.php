<?php

namespace App\Http\Controllers;

use App\Models\SalesTransaction;
use Illuminate\Http\Request;

/**
 * Printable receipt (struk) for a POS sale, sized for thermal paper.
 * ?print=1 opens the print dialog as soon as the page has loaded.
 */
class ReceiptController extends Controller
{
    public function show(Request $request, SalesTransaction $transaction)
    {
        // Cashiers reprint receipts; report viewers may open any of them.
        abort_unless($request->user()->canAny(['access pos', 'view reports']), 403);

        $transaction->load(['details.product', 'cashier', 'customer', 'cashDrawer.location']);

        return view('receipt', [
            'sale' => $transaction,
            'autoPrint' => $request->boolean('print'),
        ]);
    }
}
