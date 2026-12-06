<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Location;
use App\Models\Price;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockOpname;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

/**
 * Count stock at one location. Only products with a count entered are saved, so a partial
 * count (one shelf, or one damaged item) works the same way as a full one.
 */
class StockOpnameCreate extends Component
{
    #[Url(as: 'lokasi')]
    public $locationId = '';
    public $search = '';
    public $categoryId = '';
    public $notes = '';

    /** product_id => counted quantity (string from the input; '' = not counted) */
    public array $counts = [];
    /** product_id => reason key */
    public array $reasons = [];
    /** product_id => free note */
    public array $itemNotes = [];

    public function mount(): void
    {
        $this->locationId = $this->locationId ?: (string) (Location::where('is_active', true)->orderBy('location_id')->value('location_id') ?? '');
    }

    public function updatedLocationId(): void
    {
        // Counts belong to one location.
        $this->reset(['counts', 'reasons', 'itemNotes']);
    }

    /** "Sesuai": counted equals recorded stock for every product shown (quick start for a full count). */
    public function fillWithSystem(): void
    {
        foreach ($this->products() as $p) {
            if (!isset($this->counts[$p->product_id]) || $this->counts[$p->product_id] === '') {
                $this->counts[$p->product_id] = (string) $p->system_qty;
            }
        }
    }

    private function products()
    {
        if (!$this->locationId) {
            return collect();
        }

        $stock = Stock::where('location_id', $this->locationId)->pluck('current_stock', 'product_id');
        $cost = Price::where('location_id', $this->locationId)->pluck('average_price', 'product_id');

        return Product::with('category')
            ->where('is_active', true)
            ->where('is_stock_item', true)
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when($this->search, fn ($q) => $q->where(fn ($q) => $q->where('product_name', 'ilike', "%{$this->search}%")
                ->orWhere('product_code', 'ilike', "%{$this->search}%")->orWhere('barcode', 'ilike', "%{$this->search}%")))
            ->orderBy('product_name')
            ->get()
            ->map(function (Product $p) use ($stock, $cost) {
                $p->system_qty = (int) ($stock[$p->product_id] ?? 0);
                $p->unit_cost = (float) ($cost[$p->product_id] ?? 0);

                return $p;
            });
    }

    /** Lines with a count entered: product_id => [counted, reason, note]. */
    private function lines(): array
    {
        $lines = [];
        foreach ($this->counts as $productId => $value) {
            if ($value === '' || $value === null) {
                continue;
            }
            $lines[(int) $productId] = [
                'counted' => $value,
                'reason' => $this->reasons[$productId] ?? null,
                'note' => trim((string) ($this->itemNotes[$productId] ?? '')) ?: null,
            ];
        }

        return $lines;
    }

    public function save()
    {
        $this->authorize('edit stock');

        $this->validate([
            'locationId' => 'required|exists:locations,location_id',
            'counts.*' => 'nullable|integer|min:0|max:1000000',
            'itemNotes.*' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:255',
        ], [], ['counts.*' => 'hasil hitung', 'locationId' => 'lokasi']);

        try {
            $opname = StockOpname::record((int) $this->locationId, $this->lines(), auth()->user(), $this->notes ?: null);
        } catch (RuntimeException $e) {
            session()->flash('error', $e->getMessage());
            return null;
        }

        session()->flash('message', 'Stock opname tersimpan. Stok sudah disesuaikan dengan hasil hitung.');

        return redirect()->route('pos.stock-opname.index', ['lihat' => $opname->opname_id]);
    }

    public function render()
    {
        $products = $this->products();
        $lines = $this->lines();
        $summary = ['counted' => 0, 'different' => 0, 'value' => 0.0, 'missingReason' => 0];
        foreach ($products as $p) {
            if (!isset($lines[$p->product_id]) || !is_numeric($lines[$p->product_id]['counted'])) {
                continue;
            }
            $diff = (int) $lines[$p->product_id]['counted'] - $p->system_qty;
            $summary['counted']++;
            if ($diff !== 0) {
                $summary['different']++;
                $summary['value'] += $diff * $p->unit_cost;
                if (empty($lines[$p->product_id]['reason'])) {
                    $summary['missingReason']++;
                }
            }
        }

        return view('livewire.stock-opname-create', [
            'products' => $products,
            'summary' => $summary,
            'locations' => Location::where('is_active', true)->orderBy('location_name')->get(),
            'categories' => Category::where('is_active', true)->orderBy('category_name')->get(),
            'reasonOptions' => StockOpname::REASONS,
        ])->layout('layouts.app');
    }
}
