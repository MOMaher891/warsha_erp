<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ExternalWorkshop;
use App\Models\SubcontractJob;
use App\Models\WorkOrder;
use App\Models\CashBox;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;

class WorkshopController extends Controller
{
    protected PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function index(Request $request)
    {
        $query = ExternalWorkshop::orderBy('name');

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where('name', 'like', $term)->orWhere('code', 'like', $term)->orWhere('specialty', 'like', $term);
        }

        $workshops = $query->paginate(15)->withQueryString();
        $totalPayables = ExternalWorkshop::where('balance', '>', 0)->sum('balance');

        return view('workshops.index', compact('workshops', 'totalPayables'));
    }

    public function create()
    {
        return view('workshops.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'specialty'       => 'nullable|string',
            'phone'           => 'nullable|string',
            'address'         => 'nullable|string',
            'opening_balance' => 'nullable|numeric',
            'notes'           => 'nullable|string',
        ]);

        $count = ExternalWorkshop::count() + 1;
        $code = 'WKS-' . str_pad($count, 4, '0', STR_PAD_LEFT);
        $opening = (float) ($validated['opening_balance'] ?? 0);

        $workshop = ExternalWorkshop::create([
            'code'            => $code,
            'name'            => $validated['name'],
            'specialty'       => $validated['specialty'],
            'phone'           => $validated['phone'],
            'address'         => $validated['address'],
            'opening_balance' => $opening,
            'balance'         => $opening,
            'notes'           => $validated['notes'],
        ]);

        audit_log('create', 'external_workshops', $workshop, "إضافة الورشة الخارجية {$workshop->name}");

        return redirect()->route('workshops.index')->with('success', 'تم حفظ الورشة الخارجية بنجاح.');
    }

    public function show(ExternalWorkshop $workshop)
    {
        $workshop->load(['subcontractJobs.workOrder', 'payments.cashBox']);
        $orders = WorkOrder::with(['items', 'customer'])->where('status', '!=', 'cancelled')->orderBy('order_number')->get();
        $cashBoxes = CashBox::where('is_active', true)->get();

        $ordersJson = $orders->map(function ($o) {
            return [
                'id'            => $o->id,
                'order_number'  => $o->order_number,
                'customer_name' => $o->customer?->name ?? 'عميل نقدي',
                'items'         => $o->items->map(function ($it) {
                    return [
                        'id'        => $it->id,
                        'item_name' => $it->item_name,
                        'quantity'  => (float) $it->quantity,
                    ];
                })->values(),
            ];
        })->values();

        return view('workshops.show', compact('workshop', 'orders', 'ordersJson', 'cashBoxes'));
    }

    public function storeJob(Request $request, ExternalWorkshop $workshop)
    {
        $validated = $request->validate([
            'service_description' => 'required|string',
            'cost_amount'         => 'required|numeric|min:0.01',
            'date'                => 'required|date',
            'work_order_id'       => 'nullable|exists:work_orders,id',
            'notes'               => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $workshop) {
            $count = SubcontractJob::count() + 1;
            $jobNumber = 'SCJ-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $job = SubcontractJob::create([
                'job_number'          => $jobNumber,
                'workshop_id'         => $workshop->id,
                'work_order_id'       => $validated['work_order_id'] ?? null,
                'service_description' => $validated['service_description'],
                'cost_amount'         => (float) $validated['cost_amount'],
                'date'                => $validated['date'],
                'status'              => 'completed',
                'notes'               => $validated['notes'] ?? null,
                'created_by'          => auth()->id(),
            ]);

            // Increment workshop balance (expense payable to workshop)
            $workshop->increment('balance', $validated['cost_amount']);

            audit_log('subcontract_job', 'external_workshops', $job, "إسناد عمل باطن للورشة {$workshop->name} بقيمة {$validated['cost_amount']} ج.م");
        });

        return back()->with('success', 'تم تسجيل مهمة الورشة الخارجية بنجاح.');
    }

    public function recordPayment(Request $request, ExternalWorkshop $workshop)
    {
        $validated = $request->validate([
            'amount'         => 'required|numeric|min:0.01',
            'cash_box_id'    => 'required|exists:cash_boxes,id',
            'payment_method' => 'required|in:cash,bank_transfer,wallet,cheque',
            'payment_date'   => 'nullable|date',
            'notes'          => 'nullable|string',
        ]);

        $cashBox = CashBox::findOrFail($validated['cash_box_id']);

        $this->paymentService->recordWorkshopPayment(
            $workshop,
            (float) $validated['amount'],
            $cashBox,
            $validated['payment_method'],
            $validated['payment_date'] ?? now()->toDateString(),
            $validated['notes'] ?? null
        );

        return back()->with('success', "تم سداد مستحقات الورشة الخارجية {$workshop->name} بنجاح.");
    }

    public function makePayment(Request $request, ExternalWorkshop $workshop)
    {
        return $this->recordPayment($request, $workshop);
    }
}
