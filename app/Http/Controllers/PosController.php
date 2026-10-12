<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Item;
use App\Models\Customer;
use App\Models\CashBox;
use App\Services\OrderService;

class PosController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function index()
    {
        $finishedProducts = Item::with('category')
            ->where('is_active', true)
            ->where('current_stock', '>', 0)
            ->orderBy('name')
            ->get();

        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $cashBoxes = CashBox::where('is_active', true)->get();

        return view('pos.index', compact('finishedProducts', 'customers', 'cashBoxes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id'    => 'nullable|exists:customers,id',
            'cash_box_id'    => 'required|exists:cash_boxes,id',
            'payment_method' => 'required|in:cash,bank_transfer,wallet',
            'paid_amount'    => 'required|numeric|min:0',
            'discount'       => 'nullable|numeric|min:0',
            'items'          => 'required|array|min:1',
            'items.*.id'     => 'required|exists:items,id',
            'items.*.qty'    => 'required|numeric|min:0.001',
            'items.*.price'  => 'required|numeric|min:0',
        ]);

        $cashBox = CashBox::findOrFail($validated['cash_box_id']);
        $customer = !empty($validated['customer_id']) ? Customer::find($validated['customer_id']) : null;

        // Prepare items array
        $itemsData = [];
        foreach ($validated['items'] as $itemInput) {
            $item = Item::find($itemInput['id']);
            $itemsData[] = [
                'id'       => $item->id,
                'name'     => $item->name,
                'quantity' => (float) $itemInput['qty'],
                'price'    => (float) $itemInput['price'],
                'cost'     => (float) $item->cost_price,
            ];
        }

        $order = $this->orderService->quickShowroomSale(
            $customer,
            $itemsData,
            (float) $validated['paid_amount'],
            $cashBox,
            $validated['payment_method'],
            (float) ($validated['discount'] ?? 0),
            $request->input('notes')
        );

        $paperSize = setting('invoice_paper_size', '80mm');
        $redirectRoute = $paperSize === '80mm' ? route('orders.print_thermal', $order->id) : route('orders.print_a4', $order->id);

        return redirect($redirectRoute);
    }

    public function completeSale(Request $request)
    {
        return $this->store($request);
    }
}
