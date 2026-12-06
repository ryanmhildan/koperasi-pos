<?php

namespace App\Livewire;

use App\Models\StockOpname;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Past stock counts, newest first, with the lines that differed. */
class StockOpnameIndex extends Component
{
    use WithPagination;

    #[Url(as: 'lihat')]
    public $openId = null;

    public function toggle($opnameId): void
    {
        $this->openId = (int) $this->openId === (int) $opnameId ? null : (int) $opnameId;
    }

    public function render()
    {
        $opnames = StockOpname::with(['location', 'creator'])
            ->withCount(['items', 'items as different_count' => fn ($q) => $q->where('difference', '!=', 0)])
            ->withSum('items as value_sum', 'value')
            ->latest('opname_id')
            ->paginate(15);

        $open = $this->openId
            ? StockOpname::with(['items' => fn ($q) => $q->where('difference', '!=', 0)->orderBy('value'), 'items.product'])->find($this->openId)
            : null;

        return view('livewire.stock-opname-index', [
            'opnames' => $opnames,
            'open' => $open,
            'reasons' => StockOpname::REASONS,
        ])->layout('layouts.app');
    }
}
