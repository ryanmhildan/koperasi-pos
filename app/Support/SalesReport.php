<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Sales figures for a date range: completed sales only (cancelled ones are left out).
 * Cost of goods comes from the average purchase price stored on each sale line at the
 * time of sale (sales_transaction_details.average_price).
 */
class SalesReport
{
    public function __construct(public Carbon $from, public Carbon $to, public ?int $locationId = null)
    {
    }

    /** Sale lines in range, joined with their sale (and drawer for the location filter). */
    private function lines()
    {
        return DB::table('sales_transaction_details as d')
            ->join('sales_transactions as t', 't.transaction_id', '=', 'd.transaction_id')
            ->leftJoin('cash_drawers as c', 'c.drawer_id', '=', 't.drawer_id')
            ->where('t.status', 'completed')
            ->whereBetween('t.transaction_date', [$this->from->toDateString(), $this->to->toDateString()])
            ->when($this->locationId, fn ($q) => $q->where('c.location_id', $this->locationId));
    }

    private function sales()
    {
        return DB::table('sales_transactions as t')
            ->leftJoin('cash_drawers as c', 'c.drawer_id', '=', 't.drawer_id')
            ->where('t.status', 'completed')
            ->whereBetween('t.transaction_date', [$this->from->toDateString(), $this->to->toDateString()])
            ->when($this->locationId, fn ($q) => $q->where('c.location_id', $this->locationId));
    }

    /** @return array{count:int, revenue:float, discount:float, cost:float, profit:float, margin:?float, average:float, missingCost:int} */
    public function summary(): array
    {
        $s = $this->sales()->selectRaw('count(*) as n, coalesce(sum(t.total_amount),0) as revenue, coalesce(sum(t.discount),0) as discount')->first();
        $c = $this->lines()->selectRaw('coalesce(sum(coalesce(d.average_price,0) * d.quantity),0) as cost, count(*) filter (where d.average_price is null or d.average_price = 0) as missing')->first();

        $revenue = (float) $s->revenue;
        $cost = (float) $c->cost;

        return [
            'count' => (int) $s->n,
            'revenue' => $revenue,
            'discount' => (float) $s->discount,
            'cost' => $cost,
            'profit' => $revenue - $cost,
            'margin' => $revenue > 0 ? ($revenue - $cost) / $revenue * 100 : null,
            'average' => $s->n > 0 ? $revenue / $s->n : 0,
            'missingCost' => (int) $c->missing,
        ];
    }

    /** One row per day that had sales. */
    public function byDay()
    {
        $revenue = $this->sales()
            ->selectRaw('t.transaction_date as day, count(*) as n, sum(t.total_amount) as revenue')
            ->groupBy('t.transaction_date')->get()->keyBy('day');
        $cost = $this->lines()
            ->selectRaw('t.transaction_date as day, sum(coalesce(d.average_price,0) * d.quantity) as cost')
            ->groupBy('t.transaction_date')->pluck('cost', 'day');

        return $revenue->map(fn ($r) => (object) [
            'day' => Carbon::parse($r->day),
            'count' => (int) $r->n,
            'revenue' => (float) $r->revenue,
            'profit' => (float) $r->revenue - (float) ($cost[$r->day] ?? 0),
        ])->sortBy('day')->values();
    }

    public function topProducts(int $limit = 10)
    {
        return $this->lines()
            ->join('products as p', 'p.product_id', '=', 'd.product_id')
            ->selectRaw('p.product_code, p.product_name, sum(d.quantity) as qty, sum(d.total_price) as revenue,
                         sum(d.total_price) - sum(coalesce(d.average_price,0) * d.quantity) as profit')
            ->groupBy('p.product_id', 'p.product_code', 'p.product_name')
            ->orderByDesc('qty')->orderByDesc('revenue')
            ->limit($limit)->get();
    }

    public function byMethod()
    {
        return $this->sales()
            ->selectRaw('t.payment_method as method, count(*) as n, sum(t.total_amount) as revenue')
            ->groupBy('t.payment_method')->orderByDesc('revenue')->get();
    }

    /** Every sale line, for the CSV export. */
    public function exportLines()
    {
        return $this->lines()
            ->join('products as p', 'p.product_id', '=', 'd.product_id')
            ->leftJoin('users as u', 'u.user_id', '=', 't.cashier_id')
            ->leftJoin('locations as l', 'l.location_id', '=', 'c.location_id')
            ->select('t.transaction_date', 't.transaction_time', 't.transaction_number', 'u.full_name as cashier', 'l.location_name',
                't.payment_method', 'p.product_code', 'p.product_name', 'd.quantity', 'd.selling_price', 'd.total_price', 'd.average_price')
            ->orderBy('t.transaction_date')->orderBy('t.transaction_time')->orderBy('d.detail_id')
            ->cursor();
    }
}
