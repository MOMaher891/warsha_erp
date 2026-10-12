<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Supplier;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\Item;
use App\Models\CashBox;
use App\Services\StockService;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;

class SupplierController extends Controller
{
    protected StockService $stockService;
    protected PaymentService $paymentService;

    public function __construct(StockService $stockService, PaymentService $paymentService)
    {
        $this->stockService = $stockService;
        $this->paymentService = $paymentService;
    }

    public function index(Request $request)
    {
        $query = Supplier::orderBy('name');

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where('name', 'like', $term)->orWhere('code', 'like', $term)->orWhere('phone', 'like', $term);
        }

        $suppliers = $query->paginate(15)->withQueryString();
        $totalPayables = Supplier::where('balance', '>', 0)->sum('balance');

        return view('suppliers.index', compact('suppliers', 'totalPayables'));
    }

    public function create()
    {
        return view('suppliers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'phone'           => 'nullable|string',
            'address'         => 'nullable|string',
            'opening_balance' => 'nullable|numeric',
            'notes'           => 'nullable|string',
        ]);

        $count = Supplier::count() + 1;
        $code = 'SUP-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        $opening = (float) ($validated['opening_balance'] ?? 0);

        $supplier = Supplier::create([
            'code'            => $code,
            'name'            => $validated['name'],
            'phone'           => $validated['phone'],
            'address'         => $validated['address'],
            'opening_balance' => $opening,
            'balance'         => $opening,
            'notes'           => $validated['notes'],
        ]);

        audit_log('create', 'suppliers', $supplier, "إضافة المورد {$supplier->name} برصيد افتتاحي {$opening}");

        return redirect()->route('suppliers.index')->with('success', 'تم حفظ المورد بنجاح.');
    }

    public function show(Supplier $supplier)
    {
        $supplier->load(['purchaseInvoices.items.item', 'payments.cashBox']);
        $items = Item::where('is_active', true)->orderBy('name')->get();
        $cashBoxes = CashBox::where('is_active', true)->get();

        return view('suppliers.show', compact('supplier', 'items', 'cashBoxes'));
    }

    public function storeInvoice(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'invoice_date'      => 'required|date',
            'items'             => 'required|array|min:1',
            'items.*.item_id'   => 'required|exists:items,id',
            'items.*.quantity'  => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'notes'             => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $supplier) {
            $count = PurchaseInvoice::count() + 1;
            $invNumber = 'PUR-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $totalAmount = 0;
            foreach ($validated['items'] as $itemData) {
                $totalAmount += ((float) $itemData['quantity'] * (float) $itemData['unit_cost']);
            }

            $invoice = PurchaseInvoice::create([
                'invoice_number'   => $invNumber,
                'supplier_id'      => $supplier->id,
                'invoice_date'     => $validated['invoice_date'],
                'total_amount'     => $totalAmount,
                'paid_amount'      => 0,
                'remaining_amount' => $totalAmount,
                'status'           => 'unpaid',
                'notes'            => $validated['notes'] ?? null,
                'created_by'       => auth()->id(),
            ]);

            foreach ($validated['items'] as $itemData) {
                $qty = (float) $itemData['quantity'];
                $cost = (float) $itemData['unit_cost'];
                $item = Item::findOrFail($itemData['item_id']);

                PurchaseInvoiceItem::create([
                    'purchase_invoice_id' => $invoice->id,
                    'item_id'             => $item->id,
                    'quantity'            => $qty,
                    'unit_cost'           => $cost,
                    'total_cost'          => $qty * $cost,
                ]);

                // Update stock and weighted-average cost
                $this->stockService->recordPurchaseIn($item, $qty, $cost, $invoice);
            }

            // Update supplier balance (we owe him this amount)
            $supplier->increment('balance', $totalAmount);

            audit_log('purchase_invoice', 'suppliers', $invoice, "تسجيل فاتورة شراء رقم {$invoice->invoice_number} من المورد {$supplier->name} بمبلغ {$totalAmount} ج.م");
        });

        return back()->with('success', 'تم حفظ فاتورة المشتريات وإضافة الكميات للمخزن بنجاح.');
    }

    public function recordPayment(Request $request, Supplier $supplier)
    {
        $validated = $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'cash_box_id'    => 'required|exists:cash_boxes,id',
            'payment_method' => 'required|in:cash,bank_transfer,wallet,cheque',
            'payment_date'   => 'nullable|date',
            'notes'          => 'nullable|string',
        ]);

        $cashBox = CashBox::findOrFail($validated['cash_box_id']);

        $this->paymentService->recordSupplierPayment(
            $supplier,
            (float) $validated['amount'],
            $cashBox,
            $validated['payment_method'],
            $validated['payment_date'] ?? now()->toDateString(),
            $validated['notes'] ?? null
        );

        return back()->with('success', "تم سداد الدفعة للمورد {$supplier->name} بنجاح.");
    }

    public function makePayment(Request $request, Supplier $supplier)
    {
        return $this->recordPayment($request, $supplier);
    }
}
