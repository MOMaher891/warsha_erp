<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Worker;
use App\Models\Attendance;
use App\Models\Advance;
use App\Models\Deduction;
use App\Models\Bonus;
use App\Models\InstallationJob;
use App\Models\Payroll;
use App\Models\CashBox;
use App\Models\WorkOrder;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class WorkerController extends Controller
{
    protected PayrollService $payrollService;

    public function __construct(PayrollService $payrollService)
    {
        $this->payrollService = $payrollService;
    }

    public function index(Request $request)
    {
        $query = Worker::orderBy('name');

        if ($request->filled('pay_type')) {
            $query->where('pay_type', $request->pay_type);
        }

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where('name', 'like', $term)->orWhere('phone', 'like', $term);
        }

        $workers = $query->paginate(15)->withQueryString();

        return view('workers.index', compact('workers'));
    }

    public function create()
    {
        return view('workers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'phone'       => 'nullable|string',
            'national_id' => 'nullable|string',
            'pay_type'    => 'required|in:daily,weekly,monthly,piece',
            'rate'        => 'required|numeric|min:0',
            'hire_date'   => 'nullable|date',
            'notes'       => 'nullable|string',
        ]);

        $worker = Worker::create($validated);
        audit_log('create', 'workers', $worker, "إضافة العامل {$worker->name} بنظام أجر {$worker->payTypeLabel()} بمعدل {$worker->rate} ج.م");

        return redirect()->route('workers.index')->with('success', 'تم حفظ بيانات العامل بنجاح.');
    }

    public function edit(Worker $worker)
    {
        return view('workers.edit', compact('worker'));
    }

    public function update(Request $request, Worker $worker)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'phone'       => 'nullable|string',
            'national_id' => 'nullable|string',
            'pay_type'    => 'required|in:daily,weekly,monthly,piece',
            'rate'        => 'required|numeric|min:0',
            'hire_date'   => 'nullable|date',
            'is_active'   => 'nullable|boolean',
            'notes'       => 'nullable|string',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);

        $worker->update($validated);
        audit_log('update', 'workers', $worker, "تعديل بيانات العامل {$worker->name} بنظام أجر {$worker->payTypeLabel()} بمعدل {$worker->rate} ج.م");

        return redirect()->route('workers.show', $worker->id)->with('success', 'تم تحديث بيانات العامل بنجاح.');
    }

    public function show(Worker $worker)
    {
        $worker->load(['advances', 'deductions', 'bonuses', 'installationJobs']);
        $orders = WorkOrder::where('status', '!=', 'cancelled')->orderBy('order_number')->get();
        $cashBoxes = CashBox::where('is_active', true)->get();

        return view('workers.show', compact('worker', 'orders', 'cashBoxes'));
    }

    /**
     * One-click daily attendance sheet for all active workers on one screen.
     */
    public function attendance(Request $request)
    {
        $date = $request->input('date', Carbon::today()->toDateString());
        $workers = Worker::where('is_active', true)->orderBy('name')->get();

        // Existing attendances for this date
        $attendances = Attendance::where('date', $date)->get()->keyBy('worker_id');

        return view('workers.attendance', compact('workers', 'date', 'attendances'));
    }

    public function saveAttendance(Request $request)
    {
        $date = $request->input('date', Carbon::today()->toDateString());
        $statuses = $request->input('statuses', []);

        DB::transaction(function () use ($date, $statuses) {
            foreach ($statuses as $workerId => $status) {
                Attendance::updateOrCreate(
                    ['worker_id' => $workerId, 'date' => $date],
                    ['status' => $status]
                );
            }
            audit_log('attendance', 'workers', null, "تسجيل شيت الحضور والغياب لتاريخ {$date}");
        });

        return back()->with('success', 'تم حفظ شيت الحضور والغياب بنجاح.');
    }

    public function storeAdvance(Request $request, Worker $worker)
    {
        $validated = $request->validate([
            'amount'      => 'required|numeric|min:0.01',
            'date'        => 'required|date',
            'cash_box_id' => 'required|exists:cash_boxes,id',
            'notes'       => 'nullable|string',
        ]);

        $cashBox = CashBox::findOrFail($validated['cash_box_id']);

        DB::transaction(function () use ($validated, $worker, $cashBox) {
            // Deduct money from treasury for the advance
            app(\App\Services\TreasuryService::class)->recordExpense(
                $cashBox,
                (float) $validated['amount'],
                'worker_advance',
                $worker->id,
                "سلفة للعامل {$worker->name}",
                $validated['date']
            );

            Advance::create([
                'worker_id'   => $worker->id,
                'amount'      => (float) $validated['amount'],
                'date'        => $validated['date'],
                'status'      => 'pending',
                'cash_box_id' => $cashBox->id,
                'notes'       => $validated['notes'],
                'created_by'  => auth()->id(),
            ]);

            audit_log('advance', 'workers', $worker, "صرف سلفة للعامل {$worker->name} بمبلغ {$validated['amount']} ج.م");
        });

        return back()->with('success', 'تم صرف السلفة وقيدها على حساب العامل بنجاح.');
    }

    public function storeInstallation(Request $request, Worker $worker)
    {
        $validated = $request->validate([
            'item_name'     => 'required|string',
            'amount'        => 'required|numeric|min:0.01',
            'date'          => 'required|date',
            'work_order_id' => 'nullable|exists:work_orders,id',
            'notes'         => 'nullable|string',
        ]);

        InstallationJob::create([
            'worker_id'     => $worker->id,
            'work_order_id' => $validated['work_order_id'] ?? null,
            'item_name'     => $validated['item_name'],
            'amount'        => (float) $validated['amount'],
            'date'          => $validated['date'],
            'status'        => 'pending',
            'notes'         => $validated['notes'] ?? null,
        ]);

        audit_log('installation', 'workers', $worker, "تسجيل عمل تركيب بالقطعة للعامل {$worker->name}: {$validated['item_name']} بقيمة {$validated['amount']} ج.م");

        return back()->with('success', 'تم تسجيل بند التركيب وربطه باستحقاقات العامل بنجاح.');
    }

    public function storeDeduction(Request $request, Worker $worker)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'date'   => 'required|date',
            'reason' => 'required|string',
        ]);

        Deduction::create([
            'worker_id'  => $worker->id,
            'amount'     => (float) $validated['amount'],
            'date'       => $validated['date'],
            'reason'     => $validated['reason'],
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'تم تسجيل الاستقطاع على العامل بنجاح.');
    }

    public function storeBonus(Request $request, Worker $worker)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'date'   => 'required|date',
            'reason' => 'required|string',
        ]);

        Bonus::create([
            'worker_id'  => $worker->id,
            'amount'     => (float) $validated['amount'],
            'date'       => $validated['date'],
            'reason'     => $validated['reason'],
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'تم تسجيل المكافأة للعامل بنجاح.');
    }

    /* PAYROLL SECTION */

    public function payrollIndex()
    {
        $payrolls = Payroll::with(['cashBox', 'creator'])->orderBy('created_at', 'desc')->paginate(15);
        $cashBoxes = CashBox::where('is_active', true)->get();

        return view('workers.payrolls', compact('payrolls', 'cashBoxes'));
    }

    public function generatePayroll(Request $request)
    {
        $validated = $request->validate([
            'period_type' => 'required|in:daily,weekly,monthly,piece',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'notes'       => 'nullable|string',
        ]);

        $payroll = $this->payrollService->generatePayroll(
            $validated['period_type'],
            $validated['start_date'],
            $validated['end_date'],
            $validated['notes']
        );

        return redirect()->route('workers.payrolls.show', $payroll->id)->with('success', 'تم إعداد مسير الرواتب المبدئي بنجاح.');
    }

    public function showPayroll(Payroll $payroll)
    {
        $payroll->load(['items.worker', 'cashBox']);
        $cashBoxes = CashBox::where('is_active', true)->get();

        return view('workers.payroll_show', compact('payroll', 'cashBoxes'));
    }

    public function approveAndPayPayroll(Request $request, Payroll $payroll)
    {
        $validated = $request->validate([
            'cash_box_id' => 'required|exists:cash_boxes,id',
        ]);

        $cashBox = CashBox::findOrFail($validated['cash_box_id']);

        $this->payrollService->approveAndPay($payroll, $cashBox);

        return back()->with('success', "تم اعتماد مسير الرواتب وصرفه من صندوق {$cashBox->name} بنجاح.");
    }
}
