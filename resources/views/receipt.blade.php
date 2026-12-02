<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $sale->transaction_number }}</title>
    <style>
        /* Thermal receipt: 80mm paper, also fits 58mm (content is 48mm-72mm wide). */
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f4f6; font: 12px/1.4 ui-monospace, 'Courier New', monospace; color: #000; }
        .paper { width: 72mm; margin: 16px auto; padding: 4mm; background: #fff; }
        .center { text-align: center; }
        .logo { width: 36mm; height: auto; filter: grayscale(1) contrast(2); }
        .rule { border-top: 1px dashed #000; margin: 6px 0; }
        .row { display: flex; justify-content: space-between; gap: 8px; }
        .row span:last-child { text-align: right; white-space: nowrap; }
        .item-name { word-break: break-word; }
        .muted { font-size: 11px; }
        .total { font-size: 14px; font-weight: bold; }
        .void { border: 2px solid #000; padding: 2px; font-weight: bold; letter-spacing: 2px; }
        .actions { width: 72mm; margin: 0 auto 24px; display: flex; gap: 8px; font-family: system-ui, sans-serif; }
        .actions button { flex: 1; padding: 10px; border: 0; border-radius: 6px; background: #02076b; color: #fff; font-weight: 600; cursor: pointer; }
        .actions button.secondary { background: #fff; color: #374151; border: 1px solid #d1d5db; }
        @media print {
            body { background: #fff; }
            .paper { margin: 0; width: auto; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    @php($rp = fn ($v) => number_format((float) $v, 0, ',', '.'))

    <div class="paper">
        <div class="center">
            <img class="logo" src="{{ asset('images/logo.jpg') }}" alt="">
            <div><strong>{{ config('app.name') }}</strong></div>
            @if ($sale->cashDrawer?->location)
                <div class="muted">{{ $sale->cashDrawer->location->location_name }}</div>
            @endif
        </div>

        <div class="rule"></div>
        <div class="row muted"><span>{{ $sale->transaction_number }}</span></div>
        <div class="row muted"><span>{{ $sale->occurred_at->isoFormat('D MMM YYYY, HH:mm') }}</span><span>Kasir: {{ $sale->cashier->full_name ?? '-' }}</span></div>
        @if ($sale->customer)
            <div class="row muted"><span>Anggota: {{ $sale->customer->full_name }} ({{ $sale->customer->nrp }})</span></div>
        @endif
        @if ($sale->status === 'voided')
            <div class="center" style="margin-top:6px"><span class="void">DIBATALKAN</span></div>
        @endif
        <div class="rule"></div>

        @foreach ($sale->details as $line)
            <div class="item-name">{{ $line->product->product_name ?? 'Produk dihapus' }}</div>
            <div class="row"><span>{{ $line->quantity }} x {{ $rp($line->selling_price) }}</span><span>{{ $rp($line->total_price) }}</span></div>
        @endforeach

        <div class="rule"></div>
        @if ($sale->discount > 0)
            <div class="row"><span>Subtotal</span><span>{{ $rp($sale->sub_total) }}</span></div>
            <div class="row"><span>Hemat (diskon)</span><span>-{{ $rp($sale->discount) }}</span></div>
        @endif
        <div class="row total"><span>TOTAL</span><span>Rp {{ $rp($sale->total_amount) }}</span></div>

        @if ($sale->payment_method === 'wallet')
            <div class="row"><span>Bayar (saldo simpanan)</span><span>{{ $rp($sale->total_amount) }}</span></div>
        @elseif ($sale->amount_paid !== null)
            <div class="row"><span>Tunai</span><span>{{ $rp($sale->amount_paid) }}</span></div>
            <div class="row"><span>Kembali</span><span>{{ $rp($sale->change_amount) }}</span></div>
        @else
            <div class="row"><span>Tunai</span><span>{{ $rp($sale->total_amount) }}</span></div>
        @endif

        <div class="rule"></div>
        <div class="center muted">Terima kasih atas kunjungan Anda</div>
    </div>

    <div class="actions">
        <button type="button" onclick="window.print()">Cetak</button>
        <button type="button" class="secondary" onclick="window.close()">Tutup</button>
    </div>

    @if ($autoPrint)
        <script>window.addEventListener('load', () => window.print());</script>
    @endif
</body>
</html>
