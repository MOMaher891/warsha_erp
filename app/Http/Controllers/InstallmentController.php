<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Installment;
use App\Models\WorkOrder;
use App\Models\Customer;
use App\Models\CashBox;
use App\Services\PaymentService;
use App\Services\InstallmentService;
use Carbon\Carbon;

class InstallmentController extends Controller
{
    protected PaymentService $paymentService;
    protected InstallmentService $installmentService;

    public function __construct(PaymentService $paymentService, InstallmentService $installmentService)
    {
        $this->paymentService = $paymentService;
        $this->installmentService = $installmentService;
    }

    public function index(Request $request)
    {
        // Refresh any overdue status
        $this->installmentService->refreshOverdueStatuses();

        $query = Installment::with(['customer', 'workOrder'])->orderBy('due_date', 'asc');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('due_filter')) {
            $today = Carbon::today()->toDateString();
            if ($request->due_filter === 'today') {
                $query->whereDate('due_date', $today);
            } elseif ($request->due_filter === 'this_week') {
                $query->whereBetween('due_date', [$today, Carbon::today()->endOfWeek()->toDateString()]);
            } elseif ($request->due_filter === 'overdue') {
                $query->where('due_date', '<', $today)->whereIn('status', ['unpaid', 'partial', 'overdue']);
            }
        }

        $installments = $query->paginate(20)->withQueryString();
        $cashBoxes = CashBox::where('is_active', true)->get();

        return view('installments.index', compact('installments', 'cashBoxes'));
    }

    public function collect(Request $request)
    {
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $orders = WorkOrder::where('remaining_amount', '>', 0)->orderBy('order_number')->get();
        $cashBoxes = CashBox::where('is_active', true)->get();

        $selectedCustomerId = $request->query('customer_id');
        $selectedOrderId = $request->query('order_id');

        return view('installments.collect', compact(
            'customers',
            'orders',
            'cashBoxes',
            'selectedCustomerId',
            'selectedOrderId'
        ));
    }

    public function recordPayment(Request $request)
    {
        $validated = $request->validate([
            'customer_id'    => 'nullable|exists:customers,id',
            'work_order_id'  => 'nullable|exists:work_orders,id',
            'amount'         => 'required|numeric|min:0.01',
            'cash_box_id'    => 'required|exists:cash_boxes,id',
            'payment_method' => 'required|in:cash,bank_transfer,wallet,cheque',
            'payment_date'   => 'nullable|date',
            'notes'          => 'nullable|string',
        ]);

        if (empty($validated['customer_id']) && empty($validated['work_order_id'])) {
            return back()->with('error', 'يجب تحديد العميل أو أمر الشغل لتسجيل الدفعة.');
        }

        $order = !empty($validated['work_order_id']) ? WorkOrder::find($validated['work_order_id']) : null;
        $customer = !empty($validated['customer_id']) ? Customer::find($validated['customer_id']) : ($order?->customer);
        $cashBox = CashBox::findOrFail($validated['cash_box_id']);

        $payment = $this->paymentService->recordCustomerPayment(
            $order,
            $customer,
            (float) $validated['amount'],
            $order ? ($order->paid_amount == 0 ? 'order_deposit' : 'order_remainder') : 'customer_opening',
            $cashBox,
            $validated['payment_method'],
            $validated['payment_date'] ?? now()->toDateString(),
            $validated['notes'] ?? null
        );

        if ($order) {
            return redirect()->route('orders.show', $order->id)->with('success', "تم تسجيل الدفعة رقم {$payment->payment_number} بقيمة " . format_money($payment->amount) . " بنجاح.");
        }

        return redirect()->route('customers.show', $customer->id)->with('success', "تم تحصيل الدفعة رقم {$payment->payment_number} بقيمة " . format_money($payment->amount) . " بنجاح.");
    }

    public function createPlan(Request $request, WorkOrder $order)
    {
        $validated = $request->validate([
            'installments_count' => 'required|integer|min:2|max:36',
            'first_due_date'     => 'required|date',
            'interval_months'    => 'required|integer|min:1',
            'notes'              => 'nullable|string',
        ]);

        $this->installmentService->createPlan(
            $order,
            $validated['installments_count'],
            $validated['first_due_date'],
            $validated['interval_months'],
            null,
            $validated['notes']
        );

        return back()->with('success', 'تم إنشاء جدول الأقساط للأمر بنجاح.');
    }

    public function payInstallment(Request $request, Installment $installment)
    {
        $validated = $request->validate([
            'amount'         => 'required|numeric|min:0.01|max:' . $installment->remaining_amount,
            'cash_box_id'    => 'required|exists:cash_boxes,id',
            'payment_method' => 'required|in:cash,bank_transfer,wallet,cheque',
            'notes'          => 'nullable|string',
        ]);

        $cashBox = CashBox::findOrFail($validated['cash_box_id']);

        $payment = $this->installmentService->payInstallment(
            $installment,
            (float) $validated['amount'],
            $cashBox,
            $validated['payment_method'],
            now()->toDateString(),
            $validated['notes']
        );

        return back()->with('success', "تم سداد القسط رقم #{$installment->installment_number} بنجاح.");
    }

    public function directPayment(Request $request)
    {
        return $this->recordPayment($request);
    }

    public function pay(Request $request, Installment $installment)
    {
        return $this->payInstallment($request, $installment);
    }

    public function collectScreen(Request $request)
    {
        return $this->collect($request);
    }
}
