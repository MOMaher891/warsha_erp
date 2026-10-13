<?php

namespace App\Services;

use App\Models\WorkOrder;
use App\Models\Customer;
use App\Models\Item;
use App\Models\StockMovement;
use App\Models\CustodyStock;
use App\Models\Supplier;
use App\Models\ExternalWorkshop;
use App\Models\Worker;
use App\Models\Payroll;
use App\Models\Attendance;
use App\Models\Advance;
use App\Models\InstallationJob;
use App\Models\SawdustSale;
use App\Models\CashBox;
use App\Models\TreasuryTransaction;
use App\Models\Expense;
use App\Models\Installment;
use App\Models\AuditLog;
use Carbon\Carbon;
use Mpdf\Mpdf;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Collection;

class ReportEngine
{
    /**
     * Get the registry of all available reports grouped by business area.
     */
    public static function getAvailableReports(): array
    {
        return [
            'sales' => [
                'title' => 'تقارير المبيعات وأوامر الشغل',
                'reports' => [
                    'sales_summary'     => ['name' => 'تقرير المبيعات الشامل', 'desc' => 'حركات المبيعات حسب التواريخ وطرق السداد'],
                    'sales_by_customer' => ['name' => 'المبيعات حسب العميل', 'desc' => 'حجم المبيعات والطلبات لكل عميل'],
                    'sales_by_item'     => ['name' => 'المبيعات حسب صنف الأثاث', 'desc' => 'الكميات المباعة والإيرادات لكل بند أثاث'],
                    'orders_by_status'  => ['name' => 'أوامر الشغل حسب الحالة', 'desc' => 'الجديد، قيد التنفيذ، الجاهز، والمسلّم'],
                    'orders_profit'     => ['name' => 'ربحية أوامر الشغل', 'desc' => 'سعر الأمر ناقص تكلفة المواد والورش ومصنعية العمال'],
                    'orders_late'       => ['name' => 'الأوامر المتأخرة عن التسليم', 'desc' => 'أوامر الشغل التي تجاوزت تاريخ التسليم المتوقع'],
                ],
            ],
            'customers' => [
                'title' => 'تقارير العملاء والتحصيلات والأقساط',
                'reports' => [
                    'customer_balances'   => ['name' => 'أرصدة العملاء (له / عليه)', 'desc' => 'كشف بأرصدة جميع العملاء والديون المطلوبة'],
                    'customer_statement'  => ['name' => 'كشف حساب عميل تفصيلي', 'desc' => 'حركات الأوامر والدفعات مع الرصيد التراكمي'],
                    'installments_due'    => ['name' => 'الأقساط المستحقة والمتأخرة', 'desc' => 'متابعة الأقساط الواجبة والتحصيل الميداني'],
                    'collections_by_day'  => ['name' => 'حركة التحصيلات اليومية', 'desc' => 'جميع الدفعات المحصلة حسب الخزينة والنوع'],
                    'customers_aging'     => ['name' => 'أعمار ديون العملاء', 'desc' => 'تقادم المبالغ المطلوبة (أقل من 30 / 30-60 / أكثر من 60 يوم)'],
                ],
            ],
            'inventory' => [
                'title' => 'المخزن وأمانات خشب الشركات',
                'reports' => [
                    'stock_current'     => ['name' => 'رصيد المخزون الحالي وقيمته', 'desc' => 'جرد فوري لجميع الخامات والمنتجات وقيمتها بالمتوسط المرجح'],
                    'stock_low'         => ['name' => 'تنبيهات النواقص وحد الطلب', 'desc' => 'الأصناف التي أوشكت على النفاد في الورشة'],
                    'stock_movements'   => ['name' => 'حركة كرت الصنف التفصيلية', 'desc' => 'الوارد والمصرف والهالك لكل خامة'],
                    'stock_waste'       => ['name' => 'تقرير الهالك والتالف', 'desc' => 'الخامات التالفة وأسبابها وتكلفتها الإجمالية'],
                    'company_custody'   => ['name' => 'حساب أمانات خشب الشركات', 'desc' => 'الوارد والمستخدم في الأوامر والمرتجع والهالك لكل شركة'],
                ],
            ],
            'suppliers_workshops' => [
                'title' => 'الموردون والورش الخارجية',
                'reports' => [
                    'supplier_balances'  => ['name' => 'أرصدة الموردين وحساباتهم', 'desc' => 'المبالغ المستحقة لموردي الأخشاب والخامات'],
                    'purchases_history'  => ['name' => 'سجل فواتير المشتريات', 'desc' => 'تفاصيل فواتير الشراء وأسعار التكلفة التاريخية'],
                    'workshop_balances'  => ['name' => 'أرصدة الورش الخارجية (مقاولات باطن)', 'desc' => 'أجور الورش الخارجية (خراطة، دهانات، أويمة) والمسدد لهم'],
                ],
            ],
            'workers' => [
                'title' => 'العمال والإنتاجية ومسيرات الرواتب',
                'reports' => [
                    'workers_attendance' => ['name' => 'سجل الحضور والغياب للعمال', 'desc' => 'أيام الحضور والغياب ونصف اليوم لكل عامل'],
                    'workers_advances'   => ['name' => 'كشف السلف والاستقطاعات', 'desc' => 'السلف الممنوحة للعمال والمسدد منها والمتبقي'],
                    'workers_installations' => ['name' => 'أعمال التركيب بالقطعة', 'desc' => 'التركيبات المنفذة لكل عامل واستحقاقاتها المالية'],
                    'payroll_history'    => ['name' => 'سجل مسيرات الرواتب المصروفة', 'desc' => 'تفاصيل صافي رواتب العمال والخصومات والإضافي'],
                    'worker_statement'   => ['name' => 'كشف حساب عامل شامل', 'desc' => 'الحضور والتركيبات والسلف والمدفوعات لكل عامل'],
                ],
            ],
            'treasury' => [
                'title' => 'الخزينة والمصروفات والأرباح والخسائر',
                'reports' => [
                    'cash_book'          => ['name' => 'دفتر النقدية وحركة الخزائن', 'desc' => 'كشف الرصيد الافتتاحي والوارد والصادر والرصيد الختامي'],
                    'expenses_by_cat'    => ['name' => 'المصروفات حسب البند والفترة', 'desc' => 'مصروفات الإيجار والكهرباء والأكل والنثريات والصيانة'],
                    'daily_close_log'    => ['name' => 'سجل تقفيل اليوميات وفروق الخزينة', 'desc' => 'فحص الإقفالات اليومية وأي عجز أو زيادة مسجلة'],
                    'profit_and_loss'    => ['name' => 'قائمة الأرباح والخسائر الشاملة (P&L)', 'desc' => 'الإيرادات ناقص تكلفة الخامات ومصنعية الورش والعمال والمصروفات'],
                    'sawdust_sales'      => ['name' => 'مبيعات النشارة وحساب المشترين', 'desc' => 'إيرادات بيع النشارة والكميات بالكيس والطن'],
                ],
            ],
            'audit' => [
                'title' => 'سجل التدقيق ورقابة العمليات',
                'reports' => [
                    'audit_log'          => ['name' => 'سجل نشاط المستخدمين والعمليات الحساسة', 'desc' => 'من قام بإنشاء أو تعديل أو حذف أو سداد في النظام'],
                ],
            ],
        ];
    }

    /**
     * Execute report query and format rows + totals.
     */
    public function generate(string $reportKey, array $filters = []): array
    {
        $from = !empty($filters['from_date']) ? Carbon::parse($filters['from_date'])->startOfDay() : Carbon::now()->startOfMonth();
        $to   = !empty($filters['to_date'])   ? Carbon::parse($filters['to_date'])->endOfDay()   : Carbon::now()->endOfDay();

        return match ($reportKey) {
            'sales_summary'       => $this->reportSalesSummary($from, $to, $filters),
            'sales_by_customer'   => $this->reportSalesByCustomer($from, $to, $filters),
            'orders_by_status'    => $this->reportOrdersByStatus($from, $to, $filters),
            'orders_profit'       => $this->reportOrdersProfit($from, $to, $filters),
            'orders_late'         => $this->reportOrdersLate($filters),
            'customer_balances'   => $this->reportCustomerBalances($filters),
            'customer_statement'  => $this->reportCustomerStatement($from, $to, $filters),
            'installments_due'    => $this->reportInstallmentsDue($from, $to, $filters),
            'collections_by_day'  => $this->reportCollectionsByDay($from, $to, $filters),
            'stock_current'       => $this->reportStockCurrent($filters),
            'stock_low'           => $this->reportStockLow($filters),
            'stock_movements'     => $this->reportStockMovements($from, $to, $filters),
            'stock_waste'         => $this->reportStockWaste($from, $to, $filters),
            'company_custody'     => $this->reportCompanyCustody($filters),
            'supplier_balances'   => $this->reportSupplierBalances($filters),
            'purchases_history'   => $this->reportPurchasesHistory($from, $to, $filters),
            'workshop_balances'   => $this->reportWorkshopBalances($filters),
            'workers_attendance'  => $this->reportWorkersAttendance($from, $to, $filters),
            'workers_advances'    => $this->reportWorkersAdvances($from, $to, $filters),
            'workers_installations' => $this->reportWorkersInstallations($from, $to, $filters),
            'payroll_history'     => $this->reportPayrollHistory($from, $to, $filters),
            'cash_book'           => $this->reportCashBook($from, $to, $filters),
            'expenses_by_cat'     => $this->reportExpensesByCat($from, $to, $filters),
            'profit_and_loss'     => $this->reportProfitAndLoss($from, $to),
            'sawdust_sales'       => $this->reportSawdustSales($from, $to, $filters),
            'audit_log'           => $this->reportAuditLog($from, $to, $filters),
            default               => $this->reportSalesSummary($from, $to, $filters),
        };
    }

    /* ---------------- REPORT IMPLEMENTATIONS ---------------- */

    protected function reportSalesSummary($from, $to, $filters): array
    {
        $q = WorkOrder::with('customer')
            ->whereBetween('order_date', [$from->toDateString(), $to->toDateString()]);

        if (!empty($filters['order_type'])) {
            $q->where('order_type', $filters['order_type']);
        }

        $orders = $q->orderBy('order_date', 'desc')->get();

        $rows = [];
        $totalAmount = 0;
        $totalPaid = 0;
        $totalRemaining = 0;

        foreach ($orders as $o) {
            $rows[] = [
                'order_number' => $o->order_number,
                'date'         => format_date($o->order_date),
                'customer'     => $o->customer?->name ?? 'عميل نقدي',
                'type'         => $o->typeLabel(),
                'status'       => $o->statusLabel(),
                'final_amount' => format_money($o->final_amount),
                'paid_amount'  => format_money($o->paid_amount),
                'remaining'    => format_money($o->remaining_amount),
            ];
            $totalAmount += $o->final_amount;
            $totalPaid += $o->paid_amount;
            $totalRemaining += $o->remaining_amount;
        }

        return [
            'title'   => 'تقرير المبيعات وأوامر الشغل الشامل',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم الأمر', 'التاريخ', 'العميل', 'النوع', 'الحالة', 'الإجمالي', 'المدفوع', 'المتبقي'],
            'rows'    => $rows,
            'totals'  => [
                'الإجمالي الكلي' => format_money($totalAmount),
                'إجمالي المحصل'  => format_money($totalPaid),
                'إجمالي المتبقي' => format_money($totalRemaining),
            ],
        ];
    }

    protected function reportSalesByCustomer($from, $to, $filters): array
    {
        $customers = Customer::withCount(['workOrders' => function ($q) use ($from, $to) {
            $q->whereBetween('order_date', [$from->toDateString(), $to->toDateString()]);
        }])->withSum(['workOrders' => function ($q) use ($from, $to) {
            $q->whereBetween('order_date', [$from->toDateString(), $to->toDateString()]);
        }], 'final_amount')
        ->having('work_orders_count', '>', 0)
        ->get();

        $rows = [];
        $totalOrders = 0;
        $totalAmount = 0;

        foreach ($customers as $c) {
            $amount = (float) $c->work_orders_sum_final_amount;
            $rows[] = [
                'code'         => $c->code,
                'name'         => $c->name,
                'type'         => $c->type === 'company' ? 'شركة' : 'فرد',
                'phone'        => $c->primaryPhone() ?? '—',
                'orders_count' => $c->work_orders_count,
                'total_amount' => format_money($amount),
                'balance'      => format_money($c->balance) . ($c->balance > 0 ? ' (عليه)' : ($c->balance < 0 ? ' (له)' : '')),
            ];
            $totalOrders += $c->work_orders_count;
            $totalAmount += $amount;
        }

        return [
            'title'   => 'تقرير المبيعات حسب العميل',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['كود العميل', 'اسم العميل', 'نوع العميل', 'رقم الهاتف', 'عدد الأوامر', 'إجمالي المبيعات', 'الرصيد الحالي'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي الأوامر' => $totalOrders,
                'إجمالي المبيعات' => format_money($totalAmount),
            ],
        ];
    }

    protected function reportOrdersByStatus($from, $to, $filters): array
    {
        $orders = WorkOrder::with('customer')
            ->whereBetween('order_date', [$from->toDateString(), $to->toDateString()]);

        if (!empty($filters['status'])) {
            $orders->where('status', $filters['status']);
        }

        $list = $orders->orderBy('order_date', 'desc')->get();
        $rows = [];
        $total = 0;

        foreach ($list as $o) {
            $rows[] = [
                'order_number' => $o->order_number,
                'date'         => format_date($o->order_date),
                'delivery'     => format_date($o->expected_delivery_date),
                'customer'     => $o->customer?->name ?? 'عميل نقدي',
                'status'       => $o->statusLabel(),
                'amount'       => format_money($o->final_amount),
                'paid'         => format_money($o->paid_amount),
            ];
            $total += $o->final_amount;
        }

        return [
            'title'   => 'تقرير أوامر الشغل حسب الحالة',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم الأمر', 'تاريخ الطلب', 'تاريخ التسليم المتوقع', 'العميل', 'الحالة', 'القيمة الإجمالية', 'المدفوع'],
            'rows'    => $rows,
            'totals'  => [
                'عدد الأوامر' => count($rows),
                'إجمالي القيمة' => format_money($total),
            ],
        ];
    }

    protected function reportOrdersProfit($from, $to, $filters): array
    {
        $orders = WorkOrder::with(['materials', 'subcontractJobs', 'installationJobs'])
            ->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', '!=', 'cancelled')
            ->get();

        $rows = [];
        $totalRevenue = 0;
        $totalMaterialsCost = 0;
        $totalSubcontractCost = 0;
        $totalLaborCost = 0;
        $totalNetProfit = 0;

        foreach ($orders as $o) {
            $matCost = (float) $o->materials()->where('source', 'our_stock')->sum('total_cost');
            $subCost = (float) $o->subcontractJobs()->sum('cost_amount');
            $laborCost = (float) $o->installationJobs()->sum('amount');
            $profit = $o->final_amount - ($matCost + $subCost + $laborCost);
            $margin = $o->final_amount > 0 ? round(($profit / $o->final_amount) * 100, 1) : 0;

            $rows[] = [
                'order_number' => $o->order_number,
                'date'         => format_date($o->order_date),
                'customer'     => $o->customer?->name ?? 'عميل نقدي',
                'revenue'      => format_money($o->final_amount),
                'materials'    => format_money($matCost),
                'subcontract'  => format_money($subCost),
                'labor'        => format_money($laborCost),
                'profit'       => format_money($profit),
                'margin'       => "{$margin}%",
            ];

            $totalRevenue += $o->final_amount;
            $totalMaterialsCost += $matCost;
            $totalSubcontractCost += $subCost;
            $totalLaborCost += $laborCost;
            $totalNetProfit += $profit;
        }

        return [
            'title'   => 'تقرير ربحية أوامر الشغل (الإيراد - التكاليف المباشرة)',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم الأمر', 'التاريخ', 'العميل', 'قيمة الأمر', 'تكلفة الخامات', 'الورش الخارجية', 'أجور التركيب', 'صافي الربح', 'هامش الربح'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي الإيرادات'     => format_money($totalRevenue),
                'تكلفة الخامات'        => format_money($totalMaterialsCost),
                'تكلفة الورش الخارجية' => format_money($totalSubcontractCost),
                'تكلفة أجور العمال'    => format_money($totalLaborCost),
                'صافي الربح التقديري'  => format_money($totalNetProfit),
            ],
        ];
    }

    protected function reportOrdersLate($filters): array
    {
        $orders = WorkOrder::with('customer')
            ->whereIn('status', ['new', 'in_progress', 'ready'])
            ->where('expected_delivery_date', '<', Carbon::today()->toDateString())
            ->orderBy('expected_delivery_date', 'asc')
            ->get();

        $rows = [];
        foreach ($orders as $o) {
            $daysLate = Carbon::parse($o->expected_delivery_date)->diffInDays(Carbon::today());
            $rows[] = [
                'order_number' => $o->order_number,
                'customer'     => $o->customer?->name ?? '—',
                'phone'        => $o->customer?->primaryPhone() ?? '—',
                'delivery_date'=> format_date($o->expected_delivery_date),
                'days_late'    => "{$daysLate} يوم",
                'status'       => $o->statusLabel(),
                'remaining'    => format_money($o->remaining_amount),
            ];
        }

        return [
            'title'   => 'تقرير أوامر الشغل المتأخرة عن موعد التسليم',
            'period'  => 'حتى تاريخ اليوم ' . Carbon::today()->format('d/m/Y'),
            'columns' => ['رقم الأمر', 'اسم العميل', 'هاتف العميل', 'تاريخ التسليم المحدد', 'مدة التأخير', 'الحالة الحالية', 'المبلغ المتبقي'],
            'rows'    => $rows,
            'totals'  => [
                'عدد الأوامر المتأخرة' => count($rows),
            ],
        ];
    }

    protected function reportCustomerBalances($filters): array
    {
        $q = Customer::where('balance', '!=', 0);
        if (!empty($filters['type'])) {
            $q->where('type', $filters['type']);
        }

        $customers = $q->orderBy('balance', 'desc')->get();
        $rows = [];
        $totalOwedByCustomers = 0; // مدين لنا (عليه)
        $totalOwedToCustomers = 0; // دائن (له رصيد)

        foreach ($customers as $c) {
            $bal = (float) $c->balance;
            if ($bal > 0) {
                $totalOwedByCustomers += $bal;
                $status = 'مطلوب منه (عليه)';
            } else {
                $totalOwedToCustomers += abs($bal);
                $status = 'دائن لصالح العميل (له)';
            }

            $rows[] = [
                'code'    => $c->code,
                'name'    => $c->name,
                'type'    => $c->type === 'company' ? 'شركة' : 'فرد',
                'phone'   => $c->primaryPhone() ?? '—',
                'balance' => format_money(abs($bal)),
                'status'  => $status,
            ];
        }

        return [
            'title'   => 'تقرير أرصدة العملاء (كشف الديون والأرصدة)',
            'period'  => 'حتى تاريخ اليوم ' . Carbon::today()->format('d/m/Y'),
            'columns' => ['كود العميل', 'اسم العميل', 'نوع العميل', 'رقم الهاتف', 'المبلغ', 'حالة الرصيد'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي المطلوب من العملاء (عليه)' => format_money($totalOwedByCustomers),
                'إجمالي أرصدة العملاء الدائنة (له)' => format_money($totalOwedToCustomers),
                'صافي الرصيد المستحق للورشة'       => format_money($totalOwedByCustomers - $totalOwedToCustomers),
            ],
        ];
    }

    protected function reportCustomerStatement($from, $to, $filters): array
    {
        $customerId = $filters['customer_id'] ?? null;
        if (!$customerId) {
            return [
                'title'   => 'كشف حساب عميل',
                'period'  => 'يرجى تحديد العميل لعرض كشف الحساب',
                'columns' => ['التاريخ', 'البيان', 'رقم السند', 'عليه (مدين)', 'له (دائن)', 'الرصيد التراكمي'],
                'rows'    => [],
                'totals'  => [],
            ];
        }

        $customer = Customer::findOrFail($customerId);

        // Fetch orders and payments within period
        $orders = WorkOrder::where('customer_id', $customerId)
            ->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $payments = \App\Models\Payment::where('customer_id', $customerId)
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $entries = collect();

        foreach ($orders as $o) {
            $entries->push([
                'date'    => $o->order_date,
                'type'    => 'order',
                'desc'    => "أمر شغل رقم {$o->order_number}",
                'ref'     => $o->order_number,
                'debit'   => (float) $o->final_amount, // عليه
                'credit'  => 0,
            ]);
        }

        foreach ($payments as $p) {
            $entries->push([
                'date'    => $p->payment_date,
                'type'    => 'payment',
                'desc'    => $p->typeLabel() . ($p->notes ? " ({$p->notes})" : ''),
                'ref'     => $p->payment_number,
                'debit'   => 0,
                'credit'  => (float) $p->amount, // له (سداد)
            ]);
        }

        $sorted = $entries->sortBy('date');

        $running = (float) $customer->opening_balance;
        $rows = [];
        $totalDebit = 0;
        $totalCredit = 0;

        // Opening balance row
        $rows[] = [
            'date'    => format_date($from),
            'desc'    => 'رصيد سابق / افتتاحي',
            'ref'     => '—',
            'debit'   => $running > 0 ? format_money($running) : '0.00 ج.م',
            'credit'  => $running < 0 ? format_money(abs($running)) : '0.00 ج.م',
            'balance' => format_money(abs($running)) . ($running >= 0 ? ' عليه' : ' له'),
        ];

        foreach ($sorted as $e) {
            $running += ($e['debit'] - $e['credit']);
            $totalDebit += $e['debit'];
            $totalCredit += $e['credit'];

            $rows[] = [
                'date'    => format_date($e['date']),
                'desc'    => $e['desc'],
                'ref'     => $e['ref'],
                'debit'   => $e['debit'] > 0 ? format_money($e['debit']) : '—',
                'credit'  => $e['credit'] > 0 ? format_money($e['credit']) : '—',
                'balance' => format_money(abs($running)) . ($running >= 0 ? ' عليه' : ' له'),
            ];
        }

        return [
            'title'   => "كشف حساب العميل: {$customer->name} ({$customer->code})",
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['التاريخ', 'البيان', 'رقم السند', 'عليه (مدين)', 'له (سداد)', 'الرصيد التراكمي'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي الأوامر (عليه)' => format_money($totalDebit),
                'إجمالي السداد (له)'   => format_money($totalCredit),
                'الرصيد النهائي'       => format_money(abs($running)) . ($running >= 0 ? ' مطلوب منه (عليه)' : ' دائن لصالحه (له)'),
            ],
        ];
    }

    protected function reportInstallmentsDue($from, $to, $filters): array
    {
        $q = Installment::with(['customer', 'workOrder'])
            ->whereBetween('due_date', [$from->toDateString(), $to->toDateString()]);

        if (!empty($filters['status'])) {
            $q->where('status', $filters['status']);
        }

        $list = $q->orderBy('due_date', 'asc')->get();
        $rows = [];
        $totalDue = 0;
        $totalPaid = 0;
        $totalRemaining = 0;

        foreach ($list as $ins) {
            $rows[] = [
                'order'     => $ins->workOrder->order_number,
                'customer'  => $ins->customer->name,
                'phone'     => $ins->customer->whatsappPhone() ?? '—',
                'number'    => "قسط رقم {$ins->installment_number}",
                'due_date'  => format_date($ins->due_date),
                'amount'    => format_money($ins->amount),
                'paid'      => format_money($ins->paid_amount),
                'remaining' => format_money($ins->remaining_amount),
                'status'    => match($ins->status) {
                    'paid'    => 'مسدد بالكامل',
                    'partial' => 'مسدد جزئياً',
                    'overdue' => 'متأخر عن السداد',
                    default   => 'مستحق',
                },
            ];

            $totalDue += $ins->amount;
            $totalPaid += $ins->paid_amount;
            $totalRemaining += $ins->remaining_amount;
        }

        return [
            'title'   => 'تقرير الأقساط المستحقة والتحصيلات',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم الأمر', 'اسم العميل', 'هاتف العميل', 'رقم القسط', 'تاريخ الاستحقاق', 'قيمة القسط', 'المدفوع', 'المتبقي', 'الحالة'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي قيمة الأقساط' => format_money($totalDue),
                'إجمالي المسدد منها'  => format_money($totalPaid),
                'المتبقي غير المسدد'  => format_money($totalRemaining),
            ],
        ];
    }

    protected function reportCollectionsByDay($from, $to, $filters): array
    {
        $payments = \App\Models\Payment::with(['customer', 'cashBox', 'creator'])
            ->whereBetween('payment_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('payment_date', 'desc')
            ->get();

        $rows = [];
        $total = 0;

        foreach ($payments as $p) {
            $rows[] = [
                'number'   => $p->payment_number,
                'date'     => format_date($p->payment_date),
                'customer' => $p->customer?->name ?? '—',
                'type'     => $p->typeLabel(),
                'method'   => $p->methodLabel(),
                'box'      => $p->cashBox?->name ?? '—',
                'user'     => $p->creator?->name ?? '—',
                'amount'   => format_money($p->amount),
            ];
            $total += $p->amount;
        }

        return [
            'title'   => 'تقرير حركة التحصيلات اليومية',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم الإيصال', 'التاريخ', 'الجهة / العميل', 'نوع التحصيل', 'طريقة الدفع', 'الصندوق / الخزينة', 'المستخدم', 'المبلغ'],
            'rows'    => $rows,
            'totals'  => [
                'عدد الإيصالات'     => count($rows),
                'إجمالي التحصيلات' => format_money($total),
            ],
        ];
    }

    protected function reportStockCurrent($filters): array
    {
        $items = Item::with(['category', 'unit'])->where('is_active', true)->orderBy('name')->get();
        $rows = [];
        $totalValuation = 0;

        foreach ($items as $itm) {
            $val = (float) $itm->current_stock * (float) $itm->cost_price;
            $rows[] = [
                'code'      => $itm->code,
                'name'      => $itm->name,
                'category'  => $itm->category?->name ?? '—',
                'stock'     => format_qty($itm->current_stock, $itm->unit?->name),
                'cost'      => format_money($itm->cost_price),
                'valuation' => format_money($val),
                'min_alert' => format_qty($itm->min_stock_alert, $itm->unit?->name),
                'status'    => $itm->isLowStock() ? 'ناقص (أقل من حد الطلب)' : 'طبيعي',
            ];
            $totalValuation += $val;
        }

        return [
            'title'   => 'تقرير رصيد المخزون الحالي وقيمته المالية',
            'period'  => 'حتى تاريخ اليوم ' . Carbon::today()->format('d/m/Y'),
            'columns' => ['كود الصنف', 'اسم الصنف', 'الفئة', 'الرصيد الحالي', 'متوسط التكلفة', 'القيمة الإجمالية', 'حد الطلب', 'حالة المخزون'],
            'rows'    => $rows,
            'totals'  => [
                'عدد الأصناف'       => count($rows),
                'إجمالي تقييم المخزون' => format_money($totalValuation),
            ],
        ];
    }

    protected function reportStockLow($filters): array
    {
        $items = Item::with(['category', 'unit'])->lowStock()->get();
        $rows = [];

        foreach ($items as $itm) {
            $shortage = max(0, (float) $itm->min_stock_alert - (float) $itm->current_stock);
            $rows[] = [
                'code'      => $itm->code,
                'name'      => $itm->name,
                'category'  => $itm->category?->name ?? '—',
                'current'   => format_qty($itm->current_stock, $itm->unit?->name),
                'min_alert' => format_qty($itm->min_stock_alert, $itm->unit?->name),
                'shortage'  => format_qty($shortage, $itm->unit?->name),
                'cost'      => format_money($itm->cost_price),
            ];
        }

        return [
            'title'   => 'تقرير نواقص المخزون والأصناف دون حد الطلب',
            'period'  => 'حتى تاريخ اليوم ' . Carbon::today()->format('d/m/Y'),
            'columns' => ['كود الصنف', 'اسم الصنف', 'الفئة', 'الرصيد الحالي', 'حد الطلب المطلوب', 'كمية النقص الواجب شراؤها', 'متوسط سعر الشراء'],
            'rows'    => $rows,
            'totals'  => [
                'عدد الأصناف الناقصة' => count($rows),
            ],
        ];
    }

    protected function reportStockMovements($from, $to, $filters): array
    {
        $q = StockMovement::with(['item', 'user'])
            ->whereBetween('created_at', [$from, $to]);

        if (!empty($filters['item_id'])) {
            $q->where('item_id', $filters['item_id']);
        }

        $moves = $q->orderBy('created_at', 'desc')->get();
        $rows = [];

        foreach ($moves as $m) {
            $rows[] = [
                'date'     => format_date($m->created_at),
                'item'     => $m->item?->name ?? '—',
                'type'     => $m->typeLabel(),
                'qty'      => format_qty($m->quantity),
                'before'   => format_qty($m->stock_before),
                'after'    => format_qty($m->stock_after),
                'reason'   => $m->reason ?? '—',
                'user'     => $m->user?->name ?? '—',
            ];
        }

        return [
            'title'   => 'تقرير حركة المخزون وحركات الصرف والإدخال',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['التاريخ', 'اسم الصنف', 'نوع الحركة', 'الكمية', 'الرصيد قبل', 'الرصيد بعد', 'البيان / السبب', 'المسؤول'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي الحركات' => count($rows),
            ],
        ];
    }

    protected function reportStockWaste($from, $to, $filters): array
    {
        $moves = StockMovement::with(['item', 'user'])
            ->where('movement_type', 'waste_damage')
            ->whereBetween('created_at', [$from, $to])
            ->get();

        $rows = [];
        $totalWasteCost = 0;

        foreach ($moves as $m) {
            $rows[] = [
                'date'   => format_date($m->created_at),
                'item'   => $m->item?->name ?? '—',
                'qty'    => format_qty($m->quantity),
                'cost'   => format_money($m->unit_cost),
                'total'  => format_money($m->total_cost),
                'reason' => $m->reason ?? '—',
                'user'   => $m->user?->name ?? '—',
            ];
            $totalWasteCost += $m->total_cost;
        }

        return [
            'title'   => 'تقرير هالك وتالف المواد الخام',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['التاريخ', 'اسم الصنف', 'الكمية التالفة', 'سعر التكلفة', 'القيمة الإجمالية للتالف', 'السبب / الملاحظات', 'المسؤول'],
            'rows'    => $rows,
            'totals'  => [
                'عدد بنود الهالك'       => count($rows),
                'إجمالي تكلفة الهالك' => format_money($totalWasteCost),
            ],
        ];
    }

    protected function reportCompanyCustody($filters): array
    {
        $custodies = CustodyStock::with('customer')->get();
        $rows = [];
        $totalRemaining = 0;

        foreach ($custodies as $c) {
            $rows[] = [
                'company'   => $c->customer?->name ?? '—',
                'wood'      => $c->wood_type,
                'dim'       => $c->dimensions ?? 'عادي',
                'unit'      => $c->unit,
                'received'  => format_qty($c->received_qty),
                'used'      => format_qty($c->used_qty),
                'returned'  => format_qty($c->returned_qty),
                'waste'     => format_qty($c->waste_qty),
                'remaining' => format_qty($c->remaining_qty),
            ];
            $totalRemaining += $c->remaining_qty;
        }

        return [
            'title'   => 'تقرير حساب أمانات خشب الشركات (منفصل عن مخزون الورشة)',
            'period'  => 'حتى تاريخ اليوم ' . Carbon::today()->format('d/m/Y'),
            'columns' => ['اسم الشركة', 'نوع الخشب', 'المقاس/السمك', 'الوحدة', 'الوارد (أمانة)', 'المستخدم بالورشة', 'المرتجع للشركة', 'الهالك', 'رصيد الأمانة المتبقي'],
            'rows'    => $rows,
            'totals'  => [
                'عدد بنود الأمانات' => count($rows),
            ],
        ];
    }

    protected function reportSupplierBalances($filters): array
    {
        $suppliers = Supplier::where('balance', '!=', 0)->orderBy('balance', 'desc')->get();
        $rows = [];
        $totalWeOwe = 0;

        foreach ($suppliers as $s) {
            $rows[] = [
                'code'    => $s->code,
                'name'    => $s->name,
                'phone'   => $s->phone ?? '—',
                'balance' => format_money(abs($s->balance)),
                'status'  => $s->balance >= 0 ? 'مستحق للمورد (له علينا)' : 'مدين لنا (عليه)',
            ];
            if ($s->balance > 0) $totalWeOwe += $s->balance;
        }

        return [
            'title'   => 'تقرير أرصدة الموردين وحساباتهم',
            'period'  => 'حتى تاريخ اليوم ' . Carbon::today()->format('d/m/Y'),
            'columns' => ['كود المورد', 'اسم المورد', 'رقم الهاتف', 'الرصيد المستحق', 'حالة الحساب'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي مستحقات الموردين' => format_money($totalWeOwe),
            ],
        ];
    }

    protected function reportPurchasesHistory($from, $to, $filters): array
    {
        $invoices = \App\Models\PurchaseInvoice::with('supplier')
            ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('invoice_date', 'desc')
            ->get();

        $rows = [];
        $total = 0;

        foreach ($invoices as $inv) {
            $rows[] = [
                'number'    => $inv->invoice_number,
                'date'      => format_date($inv->invoice_date),
                'supplier'  => $inv->supplier?->name ?? '—',
                'total'     => format_money($inv->total_amount),
                'paid'      => format_money($inv->paid_amount),
                'remaining' => format_money($inv->remaining_amount),
                'status'    => match($inv->status) {
                    'paid'    => 'مسددة بالكامل',
                    'partial' => 'مسددة جزئياً',
                    default   => 'غير مسددة (آجلة)',
                },
            ];
            $total += $inv->total_amount;
        }

        return [
            'title'   => 'تقرير فواتير المشتريات وتوريد الخامات',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم الفاتورة', 'تاريخ الشراء', 'اسم المورد', 'إجمالي الفاتورة', 'المسدد منها', 'المتبقي', 'حالة السداد'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي فواتير الشراء' => format_money($total),
            ],
        ];
    }

    protected function reportWorkshopBalances($filters): array
    {
        $workshops = ExternalWorkshop::where('balance', '!=', 0)->get();
        $rows = [];
        $total = 0;

        foreach ($workshops as $w) {
            $rows[] = [
                'code'      => $w->code,
                'name'      => $w->name,
                'specialty' => $w->specialty ?? 'ورشة عامة',
                'phone'     => $w->phone ?? '—',
                'balance'   => format_money(abs($w->balance)),
                'status'    => $w->balance >= 0 ? 'مستحق للورشة (له)' : 'مدين لنا (عليه)',
            ];
            if ($w->balance > 0) $total += $w->balance;
        }

        return [
            'title'   => 'تقرير أرصدة ومستحقات الورش الخارجية (مقاولات باطن)',
            'period'  => 'حتى تاريخ اليوم ' . Carbon::today()->format('d/m/Y'),
            'columns' => ['كود الورشة', 'اسم الورشة', 'التخصص', 'رقم الهاتف', 'الرصيد الحالي', 'حالة الحساب'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي المستحق للورش الخارجية' => format_money($total),
            ],
        ];
    }

    protected function reportWorkersAttendance($from, $to, $filters): array
    {
        $workers = Worker::with(['attendances' => function ($q) use ($from, $to) {
            $q->whereBetween('date', [$from->toDateString(), $to->toDateString()]);
        }])->where('is_active', true)->get();

        $rows = [];

        foreach ($workers as $w) {
            $att = $w->attendances;
            $present = $att->where('status', 'present')->count();
            $half = $att->where('status', 'half_day')->count();
            $absent = $att->where('status', 'absent')->count();
            $leave = $att->where('status', 'leave')->count();

            $rows[] = [
                'name'     => $w->name,
                'type'     => $w->payTypeLabel(),
                'rate'     => format_money($w->rate),
                'present'  => "{$present} يوم",
                'half'     => "{$half} نصف يوم",
                'absent'   => "{$absent} يوم",
                'leave'    => "{$leave} يوم",
            ];
        }

        return [
            'title'   => 'تقرير الحضور والغياب للعمال',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['اسم العامل', 'نظام الأجر', 'معدل الأجر', 'الحضور الكامل', 'أنصاف الأيام', 'أيام الغياب', 'الإجازات'],
            'rows'    => $rows,
            'totals'  => [
                'عدد العمال' => count($rows),
            ],
        ];
    }

    protected function reportWorkersAdvances($from, $to, $filters): array
    {
        $advances = Advance::with(['worker', 'creator'])
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $rows = [];
        $total = 0;

        foreach ($advances as $adv) {
            $rows[] = [
                'date'    => format_date($adv->date),
                'worker'  => $adv->worker?->name ?? '—',
                'amount'  => format_money($adv->amount),
                'status'  => $adv->status === 'deducted' ? 'تم استقطاعها من الراتب' : 'معلقة (مطلوبة)',
                'notes'   => $adv->notes ?? '—',
            ];
            $total += $adv->amount;
        }

        return [
            'title'   => 'تقرير سلف العمال',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['التاريخ', 'اسم العامل', 'مبلغ السلفة', 'الحالة', 'ملاحظات'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي السلف' => format_money($total),
            ],
        ];
    }

    protected function reportWorkersInstallations($from, $to, $filters): array
    {
        $jobs = InstallationJob::with(['worker', 'workOrder'])
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $rows = [];
        $total = 0;

        foreach ($jobs as $j) {
            $rows[] = [
                'date'    => format_date($j->date),
                'worker'  => $j->worker?->name ?? '—',
                'item'    => $j->item_name,
                'order'   => $j->workOrder?->order_number ?? '—',
                'amount'  => format_money($j->amount),
                'status'  => $j->status === 'included_in_payroll' ? 'تم الصرف بالمسير' : 'مستحق للصرف',
            ];
            $total += $j->amount;
        }

        return [
            'title'   => 'تقرير أعمال التركيب بالقطعة للعمال',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['التاريخ', 'اسم العامل', 'بند التركيب', 'أمر الشغل', 'قيمة التركيب', 'الحالة'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي مستحقات التركيبات' => format_money($total),
            ],
        ];
    }

    protected function reportPayrollHistory($from, $to, $filters): array
    {
        $payrolls = Payroll::with(['cashBox', 'creator'])
            ->whereBetween('start_date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $rows = [];
        $total = 0;

        foreach ($payrolls as $p) {
            $rows[] = [
                'number'  => $p->payroll_number,
                'period'  => "من " . format_date($p->start_date) . " إلى " . format_date($p->end_date),
                'type'    => match($p->period_type) {
                    'daily'   => 'يومي',
                    'weekly'  => 'أسبوعي',
                    'monthly' => 'شهري',
                    'piece'   => 'بالقطعة',
                    default   => $p->period_type,
                },
                'total'   => format_money($p->total_amount),
                'status'  => $p->status === 'paid' ? 'تم الصرف للخزينة' : 'مبدئي (تحت المراجعة)',
                'paid_at' => format_date($p->paid_date),
                'box'     => $p->cashBox?->name ?? '—',
            ];
            $total += $p->total_amount;
        }

        return [
            'title'   => 'سجل مسيرات الرواتب المصروفة',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم المسير', 'فترة المسير', 'دورية الصرف', 'صافي الرواتب', 'الحالة', 'تاريخ الصرف', 'صندوق الخزينة'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي الرواتب المصروفة' => format_money($total),
            ],
        ];
    }

    protected function reportCashBook($from, $to, $filters): array
    {
        $trxs = TreasuryTransaction::with(['cashBox', 'user'])
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('transaction_date', 'asc')
            ->get();

        $rows = [];
        $totalIn = 0;
        $totalOut = 0;

        foreach ($trxs as $t) {
            $isIncome = in_array($t->type, ['income', 'transfer_in']);
            $rows[] = [
                'number' => $t->transaction_number,
                'date'   => format_date($t->transaction_date),
                'box'    => $t->cashBox?->name ?? '—',
                'desc'   => $t->description ?? '—',
                'in'     => $isIncome ? format_money($t->amount) : '—',
                'out'    => !$isIncome ? format_money($t->amount) : '—',
                'user'   => $t->user?->name ?? '—',
            ];
            if ($isIncome) $totalIn += $t->amount;
            else $totalOut += $t->amount;
        }

        return [
            'title'   => 'دفتر النقدية وحركة الخزائن والسيولة',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم الحركة', 'التاريخ', 'الخزينة/الصندوق', 'البيان والتفاصيل', 'الوارد (قبض)', 'المنصرف (دفع)', 'المسؤول'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي الوارد'   => format_money($totalIn),
                'إجمالي المنصرف' => format_money($totalOut),
                'صافي التدفق'   => format_money($totalIn - $totalOut),
            ],
        ];
    }

    protected function reportExpensesByCat($from, $to, $filters): array
    {
        $expenses = Expense::with(['category', 'cashBox', 'creator'])
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date', 'desc')
            ->get();

        $rows = [];
        $total = 0;

        foreach ($expenses as $e) {
            $rows[] = [
                'number' => $e->expense_number,
                'date'   => format_date($e->date),
                'cat'    => $e->category?->name ?? 'متفرقات',
                'amount' => format_money($e->amount),
                'box'    => $e->cashBox?->name ?? '—',
                'notes'  => $e->notes ?? '—',
                'user'   => $e->creator?->name ?? '—',
            ];
            $total += $e->amount;
        }

        return [
            'title'   => 'تقرير المصروفات النثرية والتشغيلية',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم السند', 'التاريخ', 'بند المصروف', 'المبلغ', 'الخزينة', 'البيان', 'المستخدم'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي المصروفات' => format_money($total),
            ],
        ];
    }

    protected function reportProfitAndLoss($from, $to): array
    {
        // 1. Sales revenue from orders
        $ordersRevenue = (float) WorkOrder::whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', '!=', 'cancelled')
            ->sum('final_amount');

        // 2. Sawdust revenue
        $sawdustRevenue = (float) SawdustSale::whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->sum('total_amount');

        $totalRevenue = $ordersRevenue + $sawdustRevenue;

        // 3. Material costs used in orders
        $materialCost = (float) \App\Models\WorkOrderMaterial::whereHas('workOrder', function ($q) use ($from, $to) {
            $q->whereBetween('order_date', [$from->toDateString(), $to->toDateString()])
              ->where('status', '!=', 'cancelled');
        })->where('source', 'our_stock')->sum('total_cost');

        // 4. Subcontract workshop costs
        $subcontractCost = (float) \App\Models\SubcontractJob::whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->sum('cost_amount');

        // 5. Labor / Payroll paid
        $laborCost = (float) Payroll::whereBetween('start_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', 'paid')
            ->sum('total_amount');

        // Direct Gross Profit
        $grossProfit = $totalRevenue - ($materialCost + $subcontractCost + $laborCost);

        // 6. Petty & Operating Expenses
        $operatingExpenses = (float) Expense::whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');

        // Net Profit
        $netProfit = $grossProfit - $operatingExpenses;

        $rows = [
            ['item' => 'إيرادات مبيعات وأوامر الشغل', 'amount' => format_money($ordersRevenue), 'notes' => 'قيمة أوامر الشغل المعتمدة'],
            ['item' => 'إيرادات بيع النشارة', 'amount' => format_money($sawdustRevenue), 'notes' => 'مبيعات النشارة النقدية والآجلة'],
            ['item' => 'إجمالي الإيرادات الكلية', 'amount' => format_money($totalRevenue), 'notes' => 'المبيعات + النشارة'],
            ['item' => 'تكلفة الخامات والمواد المستهلكة', 'amount' => '-' . format_money($materialCost), 'notes' => 'المواد المصروفة من المخزن للأوامر'],
            ['item' => 'تكلفة الورش الخارجية (مقاولات باطن)', 'amount' => '-' . format_money($subcontractCost), 'notes' => 'خدمات الدهان والخراطة الخارجية'],
            ['item' => 'أجور ورواتب العمال المصروفة', 'amount' => '-' . format_money($laborCost), 'notes' => 'مسيرات الرواتب المعتمدة'],
            ['item' => 'مجمل الربح التشغيلي', 'amount' => format_money($grossProfit), 'notes' => 'الإيرادات - التكاليف المباشرة'],
            ['item' => 'المصروفات النثرية والعمومية', 'amount' => '-' . format_money($operatingExpenses), 'notes' => 'كهرباء، إيجار، بوفيه، بنزين، صيانة'],
            ['item' => 'صافي الربح النهائي للنشاط', 'amount' => format_money($netProfit), 'notes' => 'مجمل الربح - المصروفات العمومية'],
        ];

        return [
            'title'   => 'قائمة الأرباح والخسائر الشاملة (Profit & Loss)',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['البند', 'المبلغ', 'ملاحظات'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي الإيرادات'   => format_money($totalRevenue),
                'إجمالي التكاليف'   => format_money($materialCost + $subcontractCost + $laborCost + $operatingExpenses),
                'صافي الربح النهائي' => format_money($netProfit),
            ],
        ];
    }

    protected function reportSawdustSales($from, $to, $filters): array
    {
        $sales = SawdustSale::with('buyer')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->get();

        $rows = [];
        $total = 0;

        foreach ($sales as $s) {
            $rows[] = [
                'number' => $s->sale_number,
                'date'   => format_date($s->date),
                'buyer'  => $s->buyer?->name ?? 'مشتري نقدي',
                'qty'    => format_qty($s->quantity, $s->unitLabel()),
                'price'  => format_money($s->unit_price),
                'total'  => format_money($s->total_amount),
                'status' => $s->is_paid ? 'كاش (مسدد)' : 'آجل على حساب المشتري',
            ];
            $total += $s->total_amount;
        }

        return [
            'title'   => 'تقرير مبيعات النشارة وحسابات المشترين',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['رقم العملية', 'التاريخ', 'المشتري', 'الكمية المباعة', 'سعر الوحدة', 'الإجمالي', 'حالة السداد'],
            'rows'    => $rows,
            'totals'  => [
                'إجمالي مبيعات النشارة' => format_money($total),
            ],
        ];
    }

    protected function reportAuditLog($from, $to, $filters): array
    {
        $logs = AuditLog::with('user')
            ->whereBetween('created_at', [$from, $to])
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        $rows = [];
        foreach ($logs as $l) {
            $rows[] = [
                'date'   => format_date($l->created_at) . ' ' . $l->created_at->format('H:i'),
                'user'   => $l->user?->name ?? 'النظام',
                'action' => $l->action,
                'module' => $l->module,
                'desc'   => $l->description ?? '—',
                'ip'     => $l->ip_address ?? '—',
            ];
        }

        return [
            'title'   => 'سجل التدقيق ورقابة العمليات',
            'period'  => "من {$from->format('d/m/Y')} إلى {$to->format('d/m/Y')}",
            'columns' => ['الوقت والتاريخ', 'المستخدم', 'نوع الحركة', 'القسم', 'تفاصيل العملية', 'عنوان IP'],
            'rows'    => $rows,
            'totals'  => [
                'عدد العمليات' => count($rows),
            ],
        ];
    }

    /* ---------------- EXPORTERS ---------------- */

    /**
     * Render and download PDF via mPDF with proper Arabic shaping and Cairo font.
     */
    public function exportPdf(string $reportKey, array $filters = []): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $reportData = $this->generate($reportKey, $filters);
        $html = view('reports.pdf_template', [
            'report' => $reportData,
        ])->render();

        $mpdf = new Mpdf([
            'mode'              => 'utf-8',
            'format'            => 'A4-L', // Landscape for wide tables
            'default_font'      => 'Cairo',
            'autoArabic'        => true,
            'autoLangToFont'    => true,
            'margin_left'       => 10,
            'margin_right'      => 10,
            'margin_top'        => 12,
            'margin_bottom'     => 12,
        ]);

        $mpdf->SetDirectionality('rtl');
        $mpdf->WriteHTML($html);

        $filename = "report-{$reportKey}-" . date('Ymd-His') . ".pdf";

        return response()->streamDownload(function () use ($mpdf) {
            echo $mpdf->Output('', 'S');
        }, $filename, [
            'Content-Type' => 'application/pdf',
        ]);
    }
}
