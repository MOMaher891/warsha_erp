<?php

namespace App\Livewire;

use Livewire\Component;
use App\Models\Customer;
use App\Models\WorkOrder;
use App\Models\Item;
use App\Models\Worker;

class GlobalSearch extends Component
{
    public string $query = '';
    public bool $isOpen = false;

    public function updatedQuery()
    {
        $this->isOpen = strlen(trim($this->query)) >= 2;
    }

    public function resetSearch()
    {
        $this->query = '';
        $this->isOpen = false;
    }

    public function render()
    {
        $customers = [];
        $orders = [];
        $items = [];
        $workers = [];

        if ($this->isOpen) {
            $term = '%' . trim($this->query) . '%';

            $customers = Customer::where('name', 'like', $term)
                ->orWhere('code', 'like', $term)
                ->orWhereHas('phones', fn($q) => $q->where('phone', 'like', $term))
                ->limit(5)
                ->get();

            $orders = WorkOrder::with('customer')
                ->where('order_number', 'like', $term)
                ->orWhereHas('customer', fn($q) => $q->where('name', 'like', $term))
                ->limit(5)
                ->get();

            $items = Item::where('name', 'like', $term)
                ->orWhere('code', 'like', $term)
                ->orWhere('barcode', 'like', $term)
                ->limit(5)
                ->get();

            $workers = Worker::where('name', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->limit(5)
                ->get();
        }

        return view('livewire.global-search', [
            'customers' => $customers,
            'orders'    => $orders,
            'items'     => $items,
            'workers'   => $workers,
        ]);
    }
}
