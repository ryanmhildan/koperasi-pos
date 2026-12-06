<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * A stock count (stock opname) at one location. Saving one sets each counted product's stock
 * to the counted quantity and records the difference, with its reason, as a stock movement.
 */
class StockOpname extends Model
{
    protected $primaryKey = 'opname_id';

    protected $fillable = ['location_id', 'created_by', 'notes'];

    /** Why stock differs from the count. Required for every line with a difference. */
    public const REASONS = [
        'selisih_hitung' => 'Selisih hitung / salah catat',
        'rusak' => 'Rusak',
        'kedaluwarsa' => 'Kedaluwarsa',
        'hilang' => 'Hilang',
        'pemakaian_sendiri' => 'Dipakai sendiri / sampel',
        'lainnya' => 'Lainnya',
    ];

    public function items()
    {
        return $this->hasMany(StockOpnameItem::class, 'opname_id', 'opname_id');
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'location_id', 'location_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by', 'user_id');
    }

    /**
     * Save a count. $lines: product_id => ['counted' => int, 'reason' => ?string, 'note' => ?string].
     *
     * Stock rows are locked and the difference is taken against the stock at the moment of
     * saving, so sales made while counting do not skew the result: the physical count wins.
     */
    public static function record(int $locationId, array $lines, User $by, ?string $notes = null): self
    {
        if ($lines === []) {
            throw new RuntimeException('Belum ada produk yang dihitung.');
        }

        return DB::transaction(function () use ($locationId, $lines, $by, $notes) {
            $opname = self::create(['location_id' => $locationId, 'created_by' => $by->user_id, 'notes' => $notes]);
            ksort($lines); // lock stock rows in a fixed order, like checkout does

            foreach ($lines as $productId => $line) {
                $product = Product::find($productId);
                if (!$product) {
                    throw new RuntimeException('Produk tidak ditemukan.');
                }

                $stock = Stock::where('product_id', $productId)->where('location_id', $locationId)->lockForUpdate()->first()
                    ?? Stock::create(['product_id' => $productId, 'location_id' => $locationId, 'current_stock' => 0, 'last_updated' => now()]);

                $system = (int) $stock->current_stock;
                $counted = (int) $line['counted'];
                $difference = $counted - $system;
                $reason = $difference === 0 ? null : ($line['reason'] ?? null);
                if ($difference !== 0 && !array_key_exists((string) $reason, self::REASONS)) {
                    throw new RuntimeException("Pilih alasan selisih untuk {$product->product_name}.");
                }

                $unitCost = (float) (Price::where('product_id', $productId)->where('location_id', $locationId)->value('average_price') ?? 0);

                $opname->items()->create([
                    'product_id' => $productId,
                    'system_qty' => $system,
                    'counted_qty' => $counted,
                    'difference' => $difference,
                    'unit_cost' => $unitCost,
                    'value' => $difference * $unitCost,
                    'reason' => $reason,
                    'note' => $line['note'] ?? null,
                ]);

                if ($difference === 0) {
                    continue;
                }

                $stock->update(['current_stock' => $counted, 'last_updated' => now()]);

                StockMovement::create([
                    'product_id' => $productId,
                    'location_id' => $locationId,
                    'movement_type' => $difference > 0 ? 'in' : 'out',
                    'quantity' => abs($difference),
                    'average_price' => $unitCost,
                    'total_price' => abs($difference) * $unitCost,
                    'reference_type' => 'stock_opname',
                    'reference_id' => $opname->opname_id,
                    'movement_date' => today(),
                    'notes' => self::REASONS[$reason] . (!empty($line['note']) ? ': ' . $line['note'] : ''),
                    'created_by' => $by->user_id,
                ]);
            }

            $diff = $opname->items()->where('difference', '!=', 0);
            \App\Support\Audit::log('stok.opname', 'Stock opname di ' . ($opname->location?->location_name ?? 'lokasi #' . $locationId) . ': ' . count($lines) . ' produk dihitung, ' . (clone $diff)->count() . ' selisih senilai Rp ' . number_format((float) $diff->sum('value'), 0, ',', '.'), $opname, null, $by->user_id);

            return $opname;
        });
    }
}
