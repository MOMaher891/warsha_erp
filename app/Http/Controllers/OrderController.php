<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WorkOrder;
use App\Models\Customer;
use App\Models\Item;
use App\Models\CashBox;
use App\Models\CustodyStock;
use App\Services\OrderService;
use App\Services\StockService;
use App\Services\CustodyService;
use Exception;

class OrderController extends Controller
{
    protected OrderService $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    public function index(Request $request)
    {
        $query = WorkOrder::with('customer')->orderBy('order_date', 'desc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('order_type')) {
            $query->where('order_type', $request->order_type);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function($q) use ($term) {
                $q->where('order_number', 'like', $term)
                  ->orWhereHas('customer', fn($c) => $c->where('name', 'like', $term));
            });
        }

        $orders = $query->paginate(15)->withQueryString();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();

        return view('orders.index', compact('orders', 'customers'));
    }

    public function create(Request $request)
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $items = Item::where('is_active', true)->orderBy('name')->get();
        $selectedCustomerId = $request->query('customer_id');

        return view('orders.create', compact('customers', 'items', 'selectedCustomerId'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'order_type'             => 'required|in:individual,company,subcontract',
            'customer_id'            => 'nullable|exists:customers,id',
            'order_date'             => 'required|date',
            'expected_delivery_date' => 'nullable|date',
            'discount_amount'        => 'nullable|numeric|min:0',
            'notes'                  => 'nullable|string',
            'items'                  => 'required|array|min:1',
            'items.*.item_name'      => 'required|string',
            'items.*.quantity'       => 'required|numeric|min:0.001',
            'items.*.unit_price'     => 'required|numeric|min:0',
            'items.*.notes'          => 'nullable|string',
            'materials'              => 'nullable|array',
        ], [
            'items.required'         => 'يجب إضافة صنف واحد على الأقل لأمر الشغل.',
            'items.*.item_name.required' => 'اسم صنف الأثاث مطلوب.',
        ]);

        $order = $this->orderService->createOrder(
            $validated,
            $validated['items'],
            $validated['materials'] ?? []
        );

        return redirect()->route('orders.show', $order->id)->with('success', "تم إنشاء أمر الشغل رقم {$order->order_number} بنجاح.");
    }

    public function show(WorkOrder $order)
    {
        $order->load(['customer', 'items', 'materials', 'statusHistories.user', 'payments.cashBox', 'installmentPlan.installments']);
        $cashBoxes = CashBox::where('is_active', true)->get();

        return view('orders.show', compact('order', 'cashBoxes'));
    }

    public function updateStatus(Request $request, WorkOrder $order)
    {
        $request->validate([
            'status' => 'required|in:new,in_progress,ready,delivered,cancelled',
            'notes'  => 'nullable|string',
        ]);

        $allowOverride = $request->boolean('allow_unpaid_override');

        try {
            $this->orderService->updateStatus($order, $request->status, $request->notes, $allowOverride);
            return back()->with('success', "تم تحديث حالة أمر الشغل إلى ({$order->statusLabel()}) بنجاح.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function printInvoice(WorkOrder $order, Request $request)
    {
        $type = $request->query('type', setting('paper_size', 'A4'));
        if ($request->routeIs('orders.print_thermal') || strtolower($type) === 'thermal' || strtolower($type) === '80mm') {
            return $this->printThermal($order);
        }
        return $this->printA4($order);
    }

    public function printA4(WorkOrder $order)
    {
        $order->load(['customer', 'items']);
        return view('invoices.print_a4', compact('order'));
    }

    public function printThermal(WorkOrder $order)
    {
        $order->load(['customer', 'items']);
        return view('invoices.print_thermal', compact('order'));
    }
}
