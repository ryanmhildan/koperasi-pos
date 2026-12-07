<?php

namespace App\Livewire;

use Livewire\Component;

use App\Models\Product;
use App\Models\Location;
use App\Models\GoodReceiptNote;
use App\Models\GrnDetail;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Price;
use Illuminate\Support\Facades\DB;

class GrnCreate extends Component
{
    // Header fields
    public $location_id;
    public $receipt_date;
    public $reference_number;
    public $notes;

    // Line items
    public $items = [];

    // Product search
    public $product_search = '';
    public $searched_products = [];

    public $locations = [];

    public $item_to_remove;
    public $confirmingRemoveItem = false;
    public $confirmingSave = false;

    protected $rules = [
        'location_id' => 'required|exists:locations,location_id',
        'receipt_date' => 'required|date',
        'items' => 'required|array|min:1',
        'items.*.product_id' => 'required',
        'items.*.quantity' => 'required|integer|min:1',
        'items.*.price' => 'required|numeric|min:0',
    ];

    public function mount()
    {
        $this->locations = Location::where('is_active', true)->get();
        $this->receipt_date = today()->format('Y-m-d');
    }

    public function updatedProductSearch()
    {
        if (strlen($this->product_search) < 2) {
            $this->searched_products = [];
            return;
        }

        $this->searched_products = Product::where('is_active', true)
            ->where(function ($query) {
                $query->where('product_name', 'ilike', '%' . $this->product_search . '%')
                      ->orWhere('product_code', 'ilike', '%' . $this->product_search . '%');
            })
            ->limit(5)
            ->get();
    }

    public function addProduct(Product $product)
    {
        if (isset($this->items[$product->product_id])) {
            $this->items[$product->product_id]['quantity']++;
        } else {
            $this->items[$product->product_id] = [
                'product_id' => $product->product_id,
                'product_name' => $product->product_name,
                'product_code' => $product->product_code,
                'quantity' => 1,
                'price' => 0, // Default cost price
            ];
        }
        $this->product_search = '';
        $this->searched_products = [];
    }

    public function confirmRemoveItem($productId)
    {
        $this->item_to_remove = $productId;
        $this->confirmingRemoveItem = true;
        $this->dispatch('open-modal', 'confirm-remove-item');
    }

    public function removeItem()
    {
        unset($this->items[$this->item_to_remove]);
        $this->confirmingRemoveItem = false;
        $this->dispatch('close-modal', 'confirm-remove-item');
    }

    public function confirmSave()
    {
        $this->validate();
        $this->confirmingSave = true;
        $this->dispatch('open-modal', 'confirm-save');
    }

    public function save()
    {
        // Validate again: save() can be called directly, without going through confirmSave().
        $this->validate();

        \App\Actions\ReceiveGoods::handle(
            (int) $this->location_id,
            $this->receipt_date,
            $this->reference_number,
            array_values($this->items),
            auth()->user(),
        );

        session()->flash('message', 'GRN berhasil dibuat.');
        return redirect()->route('pos.grn.index');
    }

    public function render()
    {
        return view('livewire.grn-create');
    }
}
