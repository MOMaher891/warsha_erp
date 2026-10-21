<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CashBox;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\TreasuryTransaction;
use App\Models\DailyClosing;
use App\Services\TreasuryService;
use Carbon\Carbon;

class TreasuryController extends Controller
{
    protected TreasuryService $treasuryService;

    public function __construct(TreasuryService $treasuryService)
    {
        $this->treasuryService = $treasuryService;
    }

    public function index(Request $request)
    {
        $cashBoxes = CashBox::where('is_active', true)->get();
        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();

        $query = TreasuryTransaction::with(['cashBox', 'expenseCategory', 'user'])
            ->orderBy('created_at', 'desc');

        if ($request->filled('cash_box_id')) {
            $query->where('cash_box_id', $request->cash_box_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('date')) {
            $query->whereDate('transaction_date', $request->date);
        }

        $transactions = $query->paginate(20)->withQueryString();

        $today = Carbon::today()->toDateString();
        $todayIncome = TreasuryTransaction::whereDate('transaction_date', $today)->whereIn('type', ['income', 'transfer_in'])->sum('amount');
        $todayExpense = TreasuryTransaction::whereDate('transaction_date', $today)->whereIn('type', ['expense', 'transfer_out'])->sum('amount');
        $totalCash = CashBox::where('is_active', true)->sum('balance');

        return view('treasury.index', compact(
            'cashBoxes',
            'categories',
            'transactions',
            'todayIncome',
            'todayExpense',
            'totalCash',
            'today'
        ));
    }

    public function createExpense()
    {
        $categories = ExpenseCategory::where('is_active', true)->orderBy('name')->get();
        $cashBoxes = CashBox::where('is_active', true)->get();

        return view('treasury.create_expense', compact('categories', 'cashBoxes'));
    }

    public function storeExpense(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:expense_categories,id',
            'amount'      => 'required|numeric|min:0.01',
            'cash_box_id' => 'required|exists:cash_boxes,id',
            'notes'       => 'nullable|string',
            'date'        => 'nullable|date',
        ]);

        $cashBox = CashBox::findOrFail($validated['cash_box_id']);
        $category = ExpenseCategory::findOrFail($validated['category_id']);
        $date = $validated['date'] ?? now()->toDateString();

        $count = Expense::whereDate('created_at', now())->count() + 1;
        $expNumber = 'EXP-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        // Record expense in treasury
        $trx = $this->treasuryService->recordExpense(
            $cashBox,
            (float) $validated['amount'],
            'expense',
            null,
            "مصروف {$category->name}" . ($validated['notes'] ? " - {$validated['notes']}" : ""),
            $date,
            $category->id
        );

        $expense = Expense::create([
            'expense_number'          => $expNumber,
            'category_id'             => $category->id,
            'cash_box_id'             => $cashBox->id,
            'amount'                  => $validated['amount'],
            'date'                    => $date,
            'notes'                   => $validated['notes'],
            'treasury_transaction_id' => $trx->id,
            'created_by'              => auth()->id(),
        ]);

        return redirect()->route('treasury.index')->with('success', "تم تسجيل المصروف بقيمة {$expense->amount} ج.م بنجاح.");
    }

    public function transfer(Request $request)
    {
        $validated = $request->validate([
            'from_cash_box_id' => 'required|different:to_cash_box_id|exists:cash_boxes,id',
            'to_cash_box_id'   => 'required|exists:cash_boxes,id',
            'amount'           => 'required|numeric|min:0.01',
            'notes'            => 'nullable|string',
        ]);

        $from = CashBox::findOrFail($validated['from_cash_box_id']);
        $to = CashBox::findOrFail($validated['to_cash_box_id']);

        if ($from->balance < $validated['amount']) {
            return back()->with('error', 'رصيد الصندوق المحول منه غير كافٍ لإتمام التحويل.');
        }

        $this->treasuryService->transfer($from, $to, (float) $validated['amount'], $validated['notes']);

        return back()->with('success', "تم تحويل {$validated['amount']} ج.م من {$from->name} إلى {$to->name} بنجاح.");
    }

    public function closeDay(Request $request)
    {
        $validated = $request->validate([
            'cash_box_id'    => 'required|exists:cash_boxes,id',
            'closing_date'   => 'required|date',
            'actual_balance' => 'required|numeric',
            'notes'          => 'nullable|string',
        ]);

        $box = CashBox::findOrFail($validated['cash_box_id']);

        $closing = $this->treasuryService->closeDay(
            $box,
            $validated['closing_date'],
            (float) $validated['actual_balance'],
            $validated['notes']
        );

        $diffMsg = $closing->difference == 0 ? 'مطابق تماماً' : ($closing->difference > 0 ? "زيادة {$closing->difference} ج.م" : "عجز {$closing->difference} ج.م");

        return back()->with('success', "تم إقفال اليومية للصندوق بنجاح ({$diffMsg}).");
    }

    public function dailyClose(Request $request)
    {
        return $this->closeDay($request);
    }

    public function adjustBalance(Request $request)
    {
        $validated = $request->validate([
            'cash_box_id' => 'required|exists:cash_boxes,id',
            'new_balance' => 'required|numeric|min:0',
            'reason'      => 'nullable|string|max:255',
        ]);

        $box = CashBox::findOrFail($validated['cash_box_id']);
        $oldBalance = (float) $box->balance;
        $newBalance = (float) $validated['new_balance'];

        if (abs($newBalance - $oldBalance) < 0.001) {
            return back()->with('info', 'الرصيد المدخل مطابق للرصيد الحالي دون أي تغيير.');
        }

        $this->treasuryService->adjustBalance(
            $box,
            $newBalance,
            $validated['reason'] ?? 'تسوية وتعديل رصيد الحساب'
        );

        return back()->with('success', "تم تعديل رصيد [{$box->name}] بنجاح من " . format_money($oldBalance) . " إلى " . format_money($newBalance) . ".");
    }
}

