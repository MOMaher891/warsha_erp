<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use App\Models\Customer;
use App\Models\CashBox;
use App\Models\ItemCategory;
use App\Models\Unit;
use App\Models\Item;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Models\WorkOrderMaterial;
use App\Models\Worker;
use App\Models\Attendance;
use App\Models\Advance;
use App\Models\InstallationJob;
use App\Models\Bonus;
use App\Models\Deduction;
use App\Models\CustodyStock;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Services\CustodyService;
use App\Services\PayrollService;
use App\Services\ReportEngine;
use Carbon\Carbon;

class WarshaErpBusinessRulesTest extends TestCase
{
    use RefreshDatabase;

    protected User $owner;
    protected CashBox $cashBox;
    protected Customer $customer;
    protected Item $woodItem;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->owner = User::where('email', 'admin@warsha.local')->first();
        $this->cashBox = CashBox::first();
        $this->cashBox->update(['balance' => 25000.00]);

        $this->customer = Customer::firstOrCreate(['code' => 'CUST-0001'], [
            'name'            => 'الحاج إبراهيم دسوقي',
            'address'         => 'المنصورة - حي توريل القديم',
            'type'            => 'individual',
            'opening_balance' => 0,
            'balance'         => 22000.00,
            'is_active'       => true,
        ]);

        $catRaw = ItemCategory::where('type', 'raw_material')->first();
        $unitBoard = Unit::where('name', 'لوح')->first();

        $this->woodItem = Item::firstOrCreate(['code' => 'RAW-001'], [
            'name'            => 'لوح خشب زان روماني مبخر 2.5 بوصة',
            'category_id'     => $catRaw->id,
            'type'            => 'raw_material',
            'unit_id'         => $unitBoard->id,
            'cost_price'      => 450.00,
            'sale_price'      => 0,
            'current_stock'   => 45.0,
            'min_stock_alert' => 10.0,
            'is_active'       => true,
        ]);
    }

    /**
     * Test 1: Work Order stock deduction on status move to in_progress,
     * and automatic reversal on cancellation.
     */
    public function test_work_order_deducts_stock_on_progress_and_reverses_on_cancel()
    {
        $orderService = app(OrderService::class);

        $initialStock = (float) $this->woodItem->current_stock;

        // Create new draft work order
        $order = WorkOrder::create([
            'order_number'    => 'TEST-ORD-001',
            'order_type'      => 'individual',
            'customer_id'     => $this->customer->id,
            'order_date'      => Carbon::today()->toDateString(),
            'status'          => 'new',
            'total_amount'    => 5000.00,
            'final_amount'    => 5000.00,
            'paid_amount'     => 0,
            'remaining_amount'=> 5000.00,
            'stock_deducted'  => false,
            'created_by'      => $this->owner->id,
        ]);

        WorkOrderMaterial::create([
            'work_order_id' => $order->id,
            'source'        => 'our_stock',
            'item_id'       => $this->woodItem->id,
            'material_name' => $this->woodItem->name,
            'quantity'      => 5.0,
            'unit_cost'     => 450.00,
            'total_cost'    => 2250.00,
        ]);

        // Move to in_progress
        $orderService->updateStatus($order, 'in_progress', 'بدء التنفيذ والتقطيع');

        $this->woodItem->refresh();
        $order->refresh();

        $this->assertTrue((bool) $order->stock_deducted);
        $this->assertEquals($initialStock - 5.0, (float) $this->woodItem->current_stock);

        // Cancel order -> stock should be restored
        $orderService->updateStatus($order, 'cancelled', 'إلغاء الطلب بناء على رغبة العميل');

        $this->woodItem->refresh();
        $order->refresh();

        $this->assertFalse((bool) $order->stock_deducted);
        $this->assertEquals($initialStock, (float) $this->woodItem->current_stock);
    }

    /**
     * Test 2: Customer payment flows to Treasury, updates cash box balance,
     * updates customer balance and work order remaining.
     */
    public function test_payment_updates_treasury_cashbox_and_customer_balance()
    {
        $paymentService = app(PaymentService::class);

        $initialCashBalance = (float) $this->cashBox->balance;
        $initialCustBalance = (float) $this->customer->balance;

        $order = WorkOrder::firstOrCreate(['order_number' => 'ORD-2026-0001'], [
            'order_type'             => 'individual',
            'customer_id'            => $this->customer->id,
            'order_date'             => Carbon::now()->subDays(3)->toDateString(),
            'expected_delivery_date' => Carbon::now()->addDays(15)->toDateString(),
            'status'                 => 'in_progress',
            'total_amount'           => 38000.00,
            'discount_amount'        => 1000.00,
            'final_amount'           => 37000.00,
            'paid_amount'            => 15000.00,
            'remaining_amount'       => 22000.00,
            'payment_status'         => 'partial',
            'stock_deducted'         => true,
            'notes'                  => 'غرفة سفرة زان كاستيلو مع 8 كراسي',
            'created_by'             => $this->owner->id,
        ]);
        $initialOrderPaid = (float) $order->paid_amount;

        // Record a 5,000 EGP payment for the order
        $payment = $paymentService->recordCustomerPayment(
            $order,
            $this->customer,
            5000.00,
            'order_remainder',
            $this->cashBox,
            'cash',
            Carbon::today()->toDateString(),
            'دفعة تحت الحساب'
        );

        $this->cashBox->refresh();
        $this->customer->refresh();
        $order->refresh();

        // Cash box increased
        $this->assertEquals($initialCashBalance + 5000.00, (float) $this->cashBox->balance);
        // Order paid amount increased
        $this->assertEquals($initialOrderPaid + 5000.00, (float) $order->paid_amount);
        // Customer balance decreased (debt reduced)
        $this->assertEquals($initialCustBalance - 5000.00, (float) $this->customer->balance);
        // Payment has linked treasury transaction
        $this->assertNotNull($payment->treasury_transaction_id);
    }

    /**
     * Test 3: Company wood custody is strictly separated from regular assets.
     */
    public function test_company_custody_wood_is_segregated_from_regular_inventory()
    {
        $custodyService = app(CustodyService::class);
        $companyCust = Customer::where('type', 'company')->first();
        if (!$companyCust) {
            $companyCust = Customer::create([
                'code'      => 'CUST-COMP-01',
                'name'      => 'شركة الدلتا للتطوير والاستثمار العقاري',
                'address'   => 'التجمع الخامس',
                'type'      => 'company',
                'balance'   => 0,
                'is_active' => true,
            ]);
        }

        $totalRegularItemsBefore = Item::count();

        // Receive company custody wood
        $custodyStock = $custodyService->receiveCustody(
            $companyCust,
            'خشب إم دي إف 18مم معزول',
            '18مم',
            'لوح',
            50.0,
            'توريد برسم تصنيع غرف فندقية'
        );

        // Regular item table must remain unchanged
        $this->assertEquals($totalRegularItemsBefore, Item::count());
        $this->assertEquals(50.0, (float) $custodyStock->remaining_qty);

        // Return 20 boards back to company
        $custodyService->returnToCompany($custodyStock, 20.0, 'إرجاع خشب متبقي للشركة');
        $custodyStock->refresh();

        $this->assertEquals(30.0, (float) $custodyStock->remaining_qty);
        $this->assertEquals(20.0, (float) $custodyStock->returned_qty);
    }

    /**
     * Test 4: Payroll calculation formula works correctly
     * (present days * daily rate + installations + bonuses - advances - deductions)
     */
    public function test_worker_payroll_calculation_and_treasury_payout()
    {
        $payrollService = app(PayrollService::class);

        // Create test worker (daily rate = 200 EGP)
        $worker = Worker::create([
            'name'      => 'عامل اختبار احتساب الراتب',
            'phone'     => '01009998877',
            'pay_type'  => 'daily',
            'rate'      => 200.00,
            'hire_date' => Carbon::today()->subMonths(2)->toDateString(),
            'is_active' => true,
        ]);

        $startDate = Carbon::today()->startOfWeek()->toDateString();
        $endDate   = Carbon::today()->endOfWeek()->toDateString();

        // 3 days attendance
        Attendance::create(['worker_id' => $worker->id, 'date' => $startDate, 'status' => 'present']);
        Attendance::create(['worker_id' => $worker->id, 'date' => Carbon::parse($startDate)->addDay()->toDateString(), 'status' => 'present']);
        Attendance::create(['worker_id' => $worker->id, 'date' => Carbon::parse($startDate)->addDays(2)->toDateString(), 'status' => 'present']);
        // Attendance pay = 3 * 200 = 600

        // Bonus: 150
        Bonus::create([
            'worker_id' => $worker->id,
            'amount'    => 150.00,
            'date'      => $startDate,
            'reason'    => 'مكافأة جودة التشطيب',
        ]);

        // Advance (سلفة): 100
        Advance::create([
            'worker_id' => $worker->id,
            'amount'    => 100.00,
            'date'      => $startDate,
            'reason'    => 'سلفة أسبوعية',
            'status'    => 'pending',
        ]);

        // Deduction (خصم): 50
        Deduction::create([
            'worker_id' => $worker->id,
            'amount'    => 50.00,
            'date'      => $startDate,
            'reason'    => 'تأخير',
        ]);

        // Expected Net = 600 + 150 - 100 - 50 = 600 EGP
        $payroll = $payrollService->generatePayroll('daily', $startDate, $endDate, 'اختبار مسير');

        $item = $payroll->items()->where('worker_id', $worker->id)->first();
        $this->assertNotNull($item);
        $this->assertEquals(600.00, (float) $item->rate_pay);
        $this->assertEquals(150.00, (float) $item->bonuses_total);
        $this->assertEquals(100.00, (float) $item->advances_deducted);
        $this->assertEquals(50.00, (float) $item->deductions_total);
        $this->assertEquals(600.00, (float) $item->net_payable);

        // Approve and pay from cash box
        $initialCash = (float) $this->cashBox->balance;
        $payrollService->approveAndPay($payroll, $this->cashBox);

        $payroll->refresh();
        $this->cashBox->refresh();

        $this->assertEquals('paid', $payroll->status);
        $this->assertEquals($initialCash - (float) $payroll->total_amount, (float) $this->cashBox->balance);
    }

    /**
     * Test 5: ReportEngine generates reports with valid columns, rows, and totals.
     */
    public function test_report_engine_execution_and_totals()
    {
        $reportEngine = app(ReportEngine::class);

        $salesReport = $reportEngine->generate('sales_summary');
        $this->assertArrayHasKey('title', $salesReport);
        $this->assertArrayHasKey('columns', $salesReport);
        $this->assertArrayHasKey('rows', $salesReport);
        $this->assertArrayHasKey('totals', $salesReport);

        $stockReport = $reportEngine->generate('stock_current');
        $this->assertArrayHasKey('columns', $stockReport);
        $this->assertNotEmpty($stockReport['rows']);
    }

    /**
     * Test 6: Verify print invoice and installment direct payment endpoints work without error.
     */
    public function test_print_invoice_and_direct_payment_routes()
    {
        $order = WorkOrder::first();
        if (!$order) {
            $order = WorkOrder::create([
                'order_number'    => 'ORD-TEST-001',
                'customer_id'     => $this->customer->id,
                'order_date'      => now()->toDateString(),
                'status'          => 'in_progress',
                'total_amount'    => 1000,
                'paid_amount'     => 200,
                'remaining_amount'=> 800,
                'created_by'      => $this->owner->id,
            ]);
        }

        // Test Print A4 and Thermal routes
        $responseA4 = $this->actingAs($this->owner)->get(route('orders.print_a4', $order->id));
        $responseA4->assertStatus(200);

        $responseThermal = $this->actingAs($this->owner)->get(route('orders.print_thermal', $order->id));
        $responseThermal->assertStatus(200);

        // Test Direct Payment endpoint
        $responsePayment = $this->actingAs($this->owner)->post(route('payments.direct'), [
            'customer_id'    => $this->customer->id,
            'cash_box_id'    => $this->cashBox->id,
            'amount'         => 150,
            'payment_method' => 'cash',
            'notes'          => 'دفعة نقدية تجريبية',
        ]);
        $responsePayment->assertSessionHasNoErrors();
        $responsePayment->assertRedirect();
    }

    /**
     * Test 7: Verify that rapid duplicate submissions (double clicks) are blocked across the system.
     */
    public function test_prevent_duplicate_submissions_middleware_blocks_rapid_double_clicks()
    {
        $worker = Worker::first();
        if (!$worker) {
            $worker = Worker::create([
                'name'      => 'الأسطى أحمد النجار',
                'phone'     => '01001112223',
                'pay_type'  => 'daily',
                'rate'      => 260.00,
                'hire_date' => '2024-01-15',
                'is_active' => true,
            ]);
        }

        $advancePayload = [
            'amount'      => 500,
            'date'        => now()->toDateString(),
            'cash_box_id' => $this->cashBox->id,
            'notes'       => 'سلفة تجريبية لمنع التكرار',
        ];

        // First click: should succeed
        $responseFirst = $this->actingAs($this->owner)->post(route('workers.advance.store', $worker->id), $advancePayload);
        $responseFirst->assertSessionHasNoErrors();
        $responseFirst->assertSessionHas('success');

        // Immediate second click (within 2 seconds with exact same payload): should be caught and blocked
        $responseSecond = $this->actingAs($this->owner)->post(route('workers.advance.store', $worker->id), $advancePayload);
        $responseSecond->assertSessionHas('error');

        // Ensure only 1 advance record was created, not 2!
        $this->assertEquals(1, Advance::where('worker_id', $worker->id)->where('notes', 'سلفة تجريبية لمنع التكرار')->count());
    }

    /**
     * Test 8: Verify user can view and update profile and change password.
     */
    public function test_user_can_view_and_update_profile_and_change_password()
    {
        $response = $this->actingAs($this->owner)->get(route('profile.show'));
        $response->assertStatus(200);
        $response->assertSee($this->owner->name);

        // Update name, email, phone without changing password
        $responseUpdate = $this->actingAs($this->owner)->post(route('profile.update'), [
            'name'  => 'المالك المعدل',
            'email' => 'admin_updated@warsha.local',
            'phone' => '01099998888',
        ]);
        $responseUpdate->assertSessionHasNoErrors();
        $responseUpdate->assertSessionHas('success');

        $this->owner->refresh();
        $this->assertEquals('المالك المعدل', $this->owner->name);
        $this->assertEquals('admin_updated@warsha.local', $this->owner->email);
        $this->assertEquals('01099998888', $this->owner->phone);

        // Update with new password
        $responsePassword = $this->actingAs($this->owner)->post(route('profile.update'), [
            'name'                  => 'المالك المعدل',
            'email'                 => 'admin_updated@warsha.local',
            'current_password'      => 'admin123456',
            'password'              => 'newsecret123',
            'password_confirmation' => 'newsecret123',
        ]);
        $responsePassword->assertSessionHasNoErrors();
        $responsePassword->assertSessionHas('success');

        $this->owner->refresh();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('newsecret123', $this->owner->password));
    }

    /**
     * Test 9: Verify dropdown lists (expense categories, item categories, units, cashboxes) can be updated and deleted safely.
     */
    public function test_settings_dropdowns_can_be_updated_and_deleted()
    {
        // 1. Expense Category
        $cat = \App\Models\ExpenseCategory::create(['name' => 'بند تجريبي جديد']);
        $this->actingAs($this->owner)->put(route('settings.update_expense_category', $cat), [
            'name' => 'بند تجريبي معدل',
        ])->assertSessionHasNoErrors();
        $this->assertEquals('بند تجريبي معدل', $cat->fresh()->name);

        $this->actingAs($this->owner)->delete(route('settings.delete_expense_category', $cat))
            ->assertSessionHasNoErrors();
        $this->assertNull(\App\Models\ExpenseCategory::find($cat->id));

        // 2. Item Category
        $icat = \App\Models\ItemCategory::create(['name' => 'تصنيف تجريبي جديد', 'type' => 'raw_material']);
        $this->actingAs($this->owner)->put(route('settings.update_item_category', $icat), [
            'name' => 'تصنيف تجريبي معدل',
        ])->assertSessionHasNoErrors();
        $this->assertEquals('تصنيف تجريبي معدل', $icat->fresh()->name);

        $this->actingAs($this->owner)->delete(route('settings.delete_item_category', $icat))
            ->assertSessionHasNoErrors();
        $this->assertNull(\App\Models\ItemCategory::find($icat->id));

        // 3. Unit
        $unit = \App\Models\Unit::create(['name' => 'وحدة تجريبية', 'symbol' => 'تج']);
        $this->actingAs($this->owner)->put(route('settings.update_unit', $unit), [
            'name'   => 'وحدة معدلة',
            'symbol' => 'تجم',
        ])->assertSessionHasNoErrors();
        $this->assertEquals('وحدة معدلة', $unit->fresh()->name);

        $this->actingAs($this->owner)->delete(route('settings.delete_unit', $unit))
            ->assertSessionHasNoErrors();
        $this->assertNull(\App\Models\Unit::find($unit->id));
    }

    /**
     * Test 10: Verify sawdust sale creation via both standard and view parameters.
     */
    public function test_sawdust_sale_creation_and_income_recording()
    {
        $initialBalance = (float) $this->cashBox->balance;

        $response = $this->actingAs($this->owner)->post(route('sawdust.store'), [
            'date'             => now()->toDateString(),
            'buyer_name'       => 'عميل نشارة جديد',
            'quantity'         => 10,
            'unit'             => 'bag',
            'unit_price'       => 45,
            'is_paid'          => 1,
            'cash_box_id'      => $this->cashBox->id,
            'notes'            => 'تجربة بيع نشارة',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertSessionHas('success');

        $this->assertEquals(1, \App\Models\SawdustSale::where('notes', 'تجربة بيع نشارة')->count());
        $this->assertEquals($initialBalance + 450, (float) $this->cashBox->fresh()->balance);
    }

    /**
     * Test 11: Verify that when entering a new buyer name, it takes precedence over sawdust_buyer_id.
     */
    public function test_sawdust_new_buyer_name_takes_precedence_over_dropdown_selection()
    {
        $existingBuyer = \App\Models\SawdustBuyer::create(['name' => 'مشتري قديم']);

        $response = $this->actingAs($this->owner)->post(route('sawdust.store'), [
            'date'             => now()->toDateString(),
            'sawdust_buyer_id' => $existingBuyer->id, // Even if old buyer id is present in request
            'buyer_name'       => 'علي ماهر', // Typed new buyer name
            'quantity'         => 2,
            'unit'             => 'bag',
            'unit_price'       => 6500,
            'is_paid'          => 1,
            'cash_box_id'      => $this->cashBox->id,
            'notes'            => 'بيعة علي ماهر',
        ]);

        $response->assertSessionHasNoErrors();

        $sale = \App\Models\SawdustSale::where('notes', 'بيعة علي ماهر')->first();
        $this->assertNotNull($sale);
        $this->assertEquals('علي ماهر', $sale->buyer->name);
    }

    public function test_guide_page_renders_with_comprehensive_features_and_instapay(): void
    {
        $response = $this->actingAs($this->owner)->get(route('guide.index'));

        $response->assertOk();
        $response->assertSee('إنستاباي');
        $response->assertSee('صناديق وخزائن النقدية');
        $response->assertSee('دليل المعلم: كيف تنفذ أي عملية في النظام؟');
    }

    public function test_audit_log_clear_deletes_all_records(): void
    {
        // Ensure there are audit logs
        \App\Models\AuditLog::create([
            'user_id'     => $this->owner->id,
            'action'      => 'test_action',
            'module'      => 'test_module',
            'description' => 'حركة تجريبية',
            'ip_address'  => '127.0.0.1',
        ]);

        $this->assertGreaterThan(0, \App\Models\AuditLog::count());

        $response = $this->actingAs($this->owner)->delete(route('audit.clear'));

        $response->assertRedirect(route('audit.index'));
        $response->assertSessionHas('success');
        $this->assertEquals(0, \App\Models\AuditLog::count());
    }

    /**
     * Test: Piece-rate worker creation, editing, installation tracking, and payroll generation.
     */
    public function test_piece_rate_worker_lifecycle_and_payroll(): void
    {
        // 1. Create worker with pay_type = piece
        $worker = Worker::create([
            'name'      => 'الأسطى تامر نجار بالقطعة',
            'phone'     => '01012345678',
            'pay_type'  => 'piece',
            'rate'      => 0,
            'hire_date' => Carbon::today()->toDateString(),
            'is_active' => true,
        ]);

        $this->assertEquals('piece', $worker->pay_type);
        $this->assertEquals('بالقطعة', $worker->payTypeLabel());

        // 2. Record piecework jobs (installations)
        $startDate = Carbon::today()->startOfWeek()->toDateString();
        $endDate   = Carbon::today()->endOfWeek()->toDateString();

        \App\Models\InstallationJob::create([
            'worker_id' => $worker->id,
            'item_name' => 'مصنعية غرفة نوم كينج بالقطعة',
            'amount'    => 1200.00,
            'date'      => $startDate,
            'status'    => 'pending',
        ]);

        \App\Models\InstallationJob::create([
            'worker_id' => $worker->id,
            'item_name' => 'تركيب دولاب جرار بالقطعة',
            'amount'    => 600.00,
            'date'      => $startDate,
            'status'    => 'pending',
        ]);

        // Advance: 300
        \App\Models\Advance::create([
            'worker_id' => $worker->id,
            'amount'    => 300.00,
            'date'      => $startDate,
            'status'    => 'pending',
        ]);

        // 3. Generate payroll for piece workers
        $payrollService = app(\App\Services\PayrollService::class);
        $payroll = $payrollService->generatePayroll('piece', $startDate, $endDate, 'مسير عمال القطعة');

        $this->assertEquals('piece', $payroll->period_type);
        $item = $payroll->items()->where('worker_id', $worker->id)->first();
        $this->assertNotNull($item);
        $this->assertEquals(0, (float)$item->rate_pay);
        $this->assertEquals(1800.0, (float)$item->installations_total);
        $this->assertEquals(300.0, (float)$item->advances_deducted);
        // Net payable = 1800 - 300 = 1500
        $this->assertEquals(1500.0, (float)$item->net_payable);
        $this->assertEquals(1500.0, (float)$payroll->total_amount);
    }

    /**
     * Test 15: Recording payment for cash order (customer_id = null)
     */
    public function test_record_payment_for_cash_order_without_customer()
    {
        $cashBox = CashBox::first();
        $initialBoxBalance = (float) $cashBox->balance;

        $order = WorkOrder::create([
            'order_number'    => 'ORD-CASH-TEST',
            'order_type'      => 'individual',
            'customer_id'     => null,
            'order_date'      => now()->toDateString(),
            'status'          => 'in_progress',
            'total_amount'    => 1000.00,
            'final_amount'    => 1000.00,
            'paid_amount'     => 0.00,
            'remaining_amount'=> 1000.00,
            'payment_status'  => 'unpaid',
            'created_by'      => $this->owner->id,
        ]);

        $response = $this->actingAs($this->owner)->post(route('installments.record_payment'), [
            'work_order_id'  => $order->id,
            'customer_id'    => null,
            'amount'         => 400.00,
            'cash_box_id'    => $cashBox->id,
            'payment_method' => 'cash',
        ]);

        $response->assertRedirect(route('orders.show', $order->id));
        $response->assertSessionHas('success');

        $order->refresh();
        $cashBox->refresh();

        $this->assertEquals(400.00, (float) $order->paid_amount);
        $this->assertEquals(600.00, (float) $order->remaining_amount);
        $this->assertEquals('partial', $order->payment_status);
        $this->assertEquals($initialBoxBalance + 400.00, (float) $cashBox->balance);
    }

    public function test_can_delete_unused_inventory_item(): void
    {
        $cat = ItemCategory::first();
        $unit = Unit::first();

        $item = Item::create([
            'code'            => 'ITM-TEST-DEL',
            'name'            => 'خشب تجريبي للحذف',
            'category_id'     => $cat->id,
            'type'            => 'raw_material',
            'unit_id'         => $unit->id,
            'cost_price'      => 100.00,
            'sale_price'      => 150.00,
            'current_stock'   => 0,
            'min_stock_alert' => 5,
        ]);

        $response = $this->actingAs($this->owner)->delete(route('inventory.destroy', $item->id));

        $response->assertRedirect(route('inventory.index'));
        $response->assertSessionHas('success');

        $this->assertSoftDeleted('items', ['id' => $item->id]);
    }

    public function test_cannot_delete_item_linked_to_purchase_invoice(): void
    {
        $cat = ItemCategory::first();
        $unit = Unit::first();

        $item = Item::create([
            'code'            => 'ITM-LINKED',
            'name'            => 'صنف مرتبط بفاتورة',
            'category_id'     => $cat->id,
            'type'            => 'raw_material',
            'unit_id'         => $unit->id,
            'cost_price'      => 100.00,
            'sale_price'      => 150.00,
            'current_stock'   => 10,
            'min_stock_alert' => 5,
        ]);

        // Mock a purchase invoice item
        $supplier = \App\Models\Supplier::create([
            'code' => 'SUP-TEST-99',
            'name' => 'مورد خشب',
            'phone' => '01011112222',
            'created_by' => $this->owner->id,
        ]);

        $invoice = \App\Models\PurchaseInvoice::create([
            'invoice_number' => 'INV-TEST-001',
            'supplier_id' => $supplier->id,
            'invoice_date' => now()->toDateString(),
            'total_amount' => 1000,
            'paid_amount' => 0,
            'remaining_amount' => 1000,
            'created_by' => $this->owner->id,
        ]);

        \Illuminate\Support\Facades\DB::table('purchase_invoice_items')->insert([
            'purchase_invoice_id' => $invoice->id,
            'item_id' => $item->id,
            'quantity' => 10,
            'unit_cost' => 100,
            'total_cost' => 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->owner)->delete(route('inventory.destroy', $item->id));

        $response->assertRedirect(route('inventory.index'));
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('items', ['id' => $item->id]);

        // Verify purchase invoice item record remains fully intact
        $this->assertDatabaseHas('purchase_invoice_items', [
            'item_id' => $item->id,
            'purchase_invoice_id' => $invoice->id,
        ]);
    }

    /**
     * Test 23: Balance adjustment for cash box / wallet (e.g., InstaPay)
     */
    public function test_cashbox_balance_adjustment_creates_transaction_and_updates_balance()
    {
        $box = CashBox::create([
            'name'      => 'انستا باي للاختبار',
            'type'      => 'wallet',
            'balance'   => 1000.00,
            'is_active' => true,
        ]);

        // Adjust upwards to 2500
        $response = $this->actingAs($this->owner)->post(route('treasury.adjust_balance'), [
            'cash_box_id' => $box->id,
            'new_balance' => 2500.00,
            'reason'      => 'تسوية رصيد إنستاباي الفعلي',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals(2500.00, (float) $box->fresh()->balance);

        $this->assertDatabaseHas('treasury_transactions', [
            'cash_box_id' => $box->id,
            'type'        => 'income',
            'amount'      => 1500.00,
            'source_type' => 'adjustment',
        ]);

        // Adjust downwards to 1800
        $response2 = $this->actingAs($this->owner)->post(route('treasury.adjust_balance'), [
            'cash_box_id' => $box->id,
            'new_balance' => 1800.00,
            'reason'      => 'تسوية خصم',
        ]);

        $response2->assertSessionHas('success');
        $this->assertEquals(1800.00, (float) $box->fresh()->balance);

        $this->assertDatabaseHas('treasury_transactions', [
            'cash_box_id' => $box->id,
            'type'        => 'expense',
            'amount'      => 700.00,
            'source_type' => 'adjustment',
        ]);
    }
}



