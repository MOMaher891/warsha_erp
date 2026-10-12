<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SawdustBuyer;
use App\Models\SawdustSale;
use App\Models\CashBox;
use App\Services\TreasuryService;
use Illuminate\Support\Facades\DB;

class SawdustController extends Controller
{
    protected TreasuryService $treasuryService;

    public function __construct(TreasuryService $treasuryService)
    {
        $this->treasuryService = $treasuryService;
    }

    public function index()
    {
        $sales = SawdustSale::with(['buyer', 'cashBox'])->orderBy('date', 'desc')->paginate(15);
        $buyers = SawdustBuyer::orderBy('name')->get();
        $cashBoxes = CashBox::where('is_active', true)->get();

        $totalSales = SawdustSale::sum('total_amount');
        $totalCollected = SawdustSale::where('is_paid', true)->sum('total_amount');

        return view('sawdust.index', compact('sales', 'buyers', 'cashBoxes', 'totalSales', 'totalCollected'));
    }

    public function store(Request $request)
    {
        // Support aliases from views
        if ($request->filled('sale_date') && !$request->filled('date')) {
            $request->merge(['date' => $request->sale_date]);
        }
        if ($request->filled('buyer_id') && !$request->filled('sawdust_buyer_id')) {
            $request->merge(['sawdust_buyer_id' => $request->buyer_id]);
        }
        if ($request->has('payment_status') && !$request->has('is_paid')) {
            $val = $request->payment_status;
            $request->merge(['is_paid' => in_array($val, ['1', 1, true, 'true', 'paid'], true) ? 1 : 0]);
        }
        if ($request->has('unit')) {
            $unit = trim((string) $request->unit);
            if ($unit === 'طن' || $unit === 'ton') {
                $request->merge(['unit' => 'ton']);
            } else {
                $request->merge(['unit' => 'bag']);
            }
        }

        $validated = $request->validate([
            'date'             => 'required|date',
            'buyer_name'       => 'nullable|string|max:255',
            'sawdust_buyer_id' => 'nullable|exists:sawdust_buyers,id',
            'quantity'         => 'required|numeric|min:0.01',
            'unit'             => 'required|in:bag,ton',
            'unit_price'       => 'required|numeric|min:0.01',
            'is_paid'          => 'required|boolean',
            'cash_box_id'      => 'nullable|exists:cash_boxes,id',
            'notes'            => 'nullable|string',
        ], [
            'date.required'       => 'يرجى تحديد تاريخ البيع.',
            'quantity.required'   => 'يرجى إدخال الكمية المباعة.',
            'quantity.min'        => 'الكمية يجب أن تكون أكبر من صفر.',
            'unit_price.required' => 'يرجى إدخال سعر الوحدة.',
            'unit_price.min'      => 'السعر يجب أن يكون أكبر من صفر.',
        ]);

        DB::transaction(function () use ($validated) {
            // Find or create buyer (New buyer name takes precedence if entered)
            $buyerName = trim((string) ($validated['buyer_name'] ?? ''));
            if ($buyerName !== '') {
                $buyer = SawdustBuyer::firstOrCreate(['name' => $buyerName]);
            } elseif (!empty($validated['sawdust_buyer_id'])) {
                $buyer = SawdustBuyer::findOrFail($validated['sawdust_buyer_id']);
            } else {
                $buyer = SawdustBuyer::firstOrCreate(['name' => 'مشتري نقدي عام']);
            }

            $qty = (float) $validated['quantity'];
            $price = (float) $validated['unit_price'];
            $total = $qty * $price;

            $count = SawdustSale::count() + 1;
            $saleNumber = 'SAW-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $trxId = null;
            $cashBoxId = null;

            if ($validated['is_paid']) {
                $chosenBoxId = !empty($validated['cash_box_id']) 
                    ? $validated['cash_box_id'] 
                    : (CashBox::where('is_active', true)->value('id') ?? CashBox::first()?->id);

                if ($chosenBoxId) {
                    $box = CashBox::findOrFail($chosenBoxId);
                    $trx = $this->treasuryService->recordIncome(
                        $box,
                        $total,
                        'sawdust_sale',
                        null,
                        "إيراد بيع نشارة خشب ({$qty} " . ($validated['unit'] === 'ton' ? 'طن' : 'شيكارة') . ")",
                        $validated['date']
                    );
                    $trxId = $trx->id;
                    $cashBoxId = $box->id;
                }
            } else {
                // Deferred -> record on buyer balance
                $buyer->increment('balance', $total);
            }

            $sale = SawdustSale::create([
                'sale_number'             => $saleNumber,
                'date'                    => $validated['date'],
                'sawdust_buyer_id'        => $buyer->id,
                'quantity'                => $qty,
                'unit'                    => $validated['unit'],
                'unit_price'              => $price,
                'total_amount'            => $total,
                'is_paid'                 => $validated['is_paid'],
                'cash_box_id'             => $cashBoxId,
                'treasury_transaction_id' => $trxId,
                'notes'                   => $validated['notes'],
                'created_by'              => auth()->id(),
            ]);

            audit_log('sawdust_sale', 'sawdust', $sale, "بيع نشارة خشب بقيمة {$total} ج.م");
        });

        return back()->with('success', 'تم تسجيل بيع النشارة بنجاح.');
    }

    public function storeBuyer(Request $request)
    {
        $validated = $request->validate([
            'name'  => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        SawdustBuyer::create($validated);

        return back()->with('success', 'تم إضافة مشتري النشارة بنجاح.');
    }
}
