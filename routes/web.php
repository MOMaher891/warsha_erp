<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\InstallmentController;
use App\Http\Controllers\TreasuryController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\CustodyController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\WorkshopController;
use App\Http\Controllers\WorkerController;
use App\Http\Controllers\SawdustController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\GuideController;

/*
|--------------------------------------------------------------------------
| Web Routes - Warsha ERP (نظام إدارة معرض وورشة الأثاث)
|--------------------------------------------------------------------------
*/

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    // Profile & Password Change & Theme Preference
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile.show');
    Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::get('/password/change', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/password/change', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::post('/user/theme', [AuthController::class, 'updateThemePreference'])->name('user.theme');

    // Dashboard & Interactive Workshop Guide
    Route::get('/', fn() => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/guide', [GuideController::class, 'index'])->name('guide.index');

    // Customers (العملاء)
    Route::resource('customers', CustomerController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/customers/{customer}/pricelist', [CustomerController::class, 'savePriceList'])->name('customers.pricelist.store');
    Route::post('/customers/{customer}/price-list/save', [CustomerController::class, 'savePriceList'])->name('customers.price_list.save');

    // Work Orders (أوامر الشغل والتصنيع)
    Route::resource('orders', OrderController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
    Route::post('/orders/{order}/update-status', [OrderController::class, 'updateStatus'])->name('orders.update_status');
    Route::get('/orders/{order}/print', [OrderController::class, 'printInvoice'])->name('orders.print');
    Route::get('/orders/{order}/print-a4', [OrderController::class, 'printInvoice'])->name('orders.print_a4');
    Route::get('/orders/{order}/print-thermal', [OrderController::class, 'printInvoice'])->name('orders.print_thermal');

    // Showroom Direct POS (نقطة بيع المعرض السريعة)
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::post('/pos/sale', [PosController::class, 'completeSale'])->name('pos.sale');
    Route::post('/pos/store', [PosController::class, 'completeSale'])->name('pos.store');

    // Payments & Installments (التحصيل والأقساط)
    Route::get('/installments', [InstallmentController::class, 'index'])->name('installments.index');
    Route::post('/installments/{installment}/pay', [InstallmentController::class, 'pay'])->name('installments.pay');
    Route::get('/installments/collect', [InstallmentController::class, 'collectScreen'])->name('installments.collect');
    Route::post('/payments/direct', [InstallmentController::class, 'directPayment'])->name('payments.direct');
    Route::post('/installments/record-payment', [InstallmentController::class, 'directPayment'])->name('installments.record_payment');

    // Treasury & Petty Expenses (الخزينة والمصروفات النثرية)
    Route::get('/treasury', [TreasuryController::class, 'index'])->name('treasury.index');
    Route::get('/treasury/expenses/create', [TreasuryController::class, 'createExpense'])->name('treasury.expense.create');
    Route::get('/treasury/expenses/new', [TreasuryController::class, 'createExpense'])->name('treasury.expenses.create');
    Route::post('/treasury/expenses', [TreasuryController::class, 'storeExpense'])->name('treasury.expenses.store');
    Route::post('/treasury/expense/store', [TreasuryController::class, 'storeExpense'])->name('treasury.expense.store');
    Route::post('/treasury/transfer', [TreasuryController::class, 'transfer'])->name('treasury.transfer');
    Route::post('/treasury/close', [TreasuryController::class, 'dailyClose'])->name('treasury.close');
    Route::post('/treasury/close-day', [TreasuryController::class, 'dailyClose'])->name('treasury.close_day');
    Route::post('/treasury/adjust-balance', [TreasuryController::class, 'adjustBalance'])->name('treasury.adjust_balance');

    // Inventory (المخزن والخامات)
    Route::get('/inventory/stocktake/create', [InventoryController::class, 'stocktake'])->name('inventory.stocktake');
    Route::post('/inventory/stocktake', [InventoryController::class, 'storeStocktake'])->name('inventory.stocktake.store');
    Route::resource('inventory', InventoryController::class)->parameters(['inventory' => 'item'])->only(['index', 'create', 'store', 'show', 'destroy']);
    Route::post('/inventory/{item}/movement', [InventoryController::class, 'addMovement'])->name('inventory.movement');

    // Custody Stock (أمانات خشب الشركات)
    Route::get('/custody', [CustodyController::class, 'index'])->name('custody.index');
    Route::post('/custody/receive', [CustodyController::class, 'receive'])->name('custody.receive');
    Route::post('/custody/store', [CustodyController::class, 'receive'])->name('custody.store');
    Route::post('/custody/return', [CustodyController::class, 'returnCustody'])->name('custody.return');

    // Suppliers & Purchases (الموردون والمشتريات)
    Route::resource('suppliers', SupplierController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/suppliers/{supplier}/invoice', [SupplierController::class, 'storeInvoice'])->name('suppliers.invoice.store');
    Route::post('/suppliers/{supplier}/store-invoice', [SupplierController::class, 'storeInvoice'])->name('suppliers.store_invoice');
    Route::post('/suppliers/{supplier}/pay', [SupplierController::class, 'makePayment'])->name('suppliers.pay');
    Route::post('/suppliers/{supplier}/record-payment', [SupplierController::class, 'makePayment'])->name('suppliers.record_payment');

    // External Workshops (الورش الخارجية ومقاولو الباطن)
    Route::resource('workshops', WorkshopController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/workshops/{workshop}/job', [WorkshopController::class, 'storeJob'])->name('workshops.job.store');
    Route::post('/workshops/{workshop}/store-job', [WorkshopController::class, 'storeJob'])->name('workshops.store_job');
    Route::post('/workshops/{workshop}/pay', [WorkshopController::class, 'makePayment'])->name('workshops.pay');
    Route::post('/workshops/{workshop}/record-payment', [WorkshopController::class, 'makePayment'])->name('workshops.record_payment');

    // Workers, Attendance & Payroll (العمال والحضور والرواتب)
    Route::get('/attendance', [WorkerController::class, 'attendance'])->name('workers.attendance');
    Route::post('/attendance', [WorkerController::class, 'saveAttendance'])->name('workers.attendance.store');
    Route::post('/attendance/save', [WorkerController::class, 'saveAttendance'])->name('workers.attendance.save');
    Route::get('/payrolls', [WorkerController::class, 'payrollIndex'])->name('workers.payrolls');
    Route::get('/payrolls/list', [WorkerController::class, 'payrollIndex'])->name('workers.payrolls.index');
    Route::post('/payrolls/generate', [WorkerController::class, 'generatePayroll'])->name('workers.payrolls.generate');
    Route::get('/payrolls/{payroll}', [WorkerController::class, 'showPayroll'])->name('workers.payrolls.show');
    Route::post('/payrolls/{payroll}/approve', [WorkerController::class, 'approveAndPayPayroll'])->name('workers.payrolls.approve');

    Route::resource('workers', WorkerController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::post('/workers/{worker}/advance', [WorkerController::class, 'storeAdvance'])->name('workers.advance');
    Route::post('/workers/{worker}/advance/store', [WorkerController::class, 'storeAdvance'])->name('workers.advance.store');
    Route::post('/workers/{worker}/installation', [WorkerController::class, 'storeInstallation'])->name('workers.installation');
    Route::post('/workers/{worker}/installation/store', [WorkerController::class, 'storeInstallation'])->name('workers.installation.store');
    Route::post('/workers/{worker}/deduction', [WorkerController::class, 'storeDeduction'])->name('workers.deduction');
    Route::post('/workers/{worker}/deduction/store', [WorkerController::class, 'storeDeduction'])->name('workers.deduction.store');
    Route::post('/workers/{worker}/bonus', [WorkerController::class, 'storeBonus'])->name('workers.bonus');
    Route::post('/workers/{worker}/bonus/store', [WorkerController::class, 'storeBonus'])->name('workers.bonus.store');

    // Sawdust Sales (مبيعات النشارة)
    Route::get('/sawdust', [SawdustController::class, 'index'])->name('sawdust.index');
    Route::post('/sawdust', [SawdustController::class, 'store'])->name('sawdust.store');
    Route::post('/sawdust/buyer', [SawdustController::class, 'storeBuyer'])->name('sawdust.buyer.store');

    // Reports Center (مركز التقارير والتصدير)
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/{key}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/reports/{key}/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/{key}/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');
    Route::get('/reports/{key}/print', [ReportController::class, 'print'])->name('reports.print');

    // Settings & Branding (الإعدادات وتخصيص النظام)
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/colors', [SettingsController::class, 'updateColors'])->name('settings.colors');
    Route::post('/settings/colors/reset', [SettingsController::class, 'resetColors'])->name('settings.reset_colors');
    Route::post('/settings/dropdowns', [SettingsController::class, 'updateDropdowns'])->name('settings.dropdowns');
    Route::post('/settings/backup', [SettingsController::class, 'createBackup'])->name('settings.backup');
    Route::post('/settings/expense-category/add', [SettingsController::class, 'addExpenseCategory'])->name('settings.add_expense_category');
    Route::put('/settings/expense-category/{category}', [SettingsController::class, 'updateExpenseCategory'])->name('settings.update_expense_category');
    Route::delete('/settings/expense-category/{category}', [SettingsController::class, 'deleteExpenseCategory'])->name('settings.delete_expense_category');

    Route::post('/settings/item-category/add', [SettingsController::class, 'addItemCategory'])->name('settings.add_item_category');
    Route::put('/settings/item-category/{category}', [SettingsController::class, 'updateItemCategory'])->name('settings.update_item_category');
    Route::delete('/settings/item-category/{category}', [SettingsController::class, 'deleteItemCategory'])->name('settings.delete_item_category');

    Route::post('/settings/unit/add', [SettingsController::class, 'addUnit'])->name('settings.add_unit');
    Route::put('/settings/unit/{unit}', [SettingsController::class, 'updateUnit'])->name('settings.update_unit');
    Route::delete('/settings/unit/{unit}', [SettingsController::class, 'deleteUnit'])->name('settings.delete_unit');

    Route::post('/settings/cash-box/add', [SettingsController::class, 'addCashBox'])->name('settings.add_cash_box');
    Route::put('/settings/cash-box/{cashBox}', [SettingsController::class, 'updateCashBox'])->name('settings.update_cash_box');
    Route::delete('/settings/cash-box/{cashBox}', [SettingsController::class, 'deleteCashBox'])->name('settings.delete_cash_box');

    // Audit Log (سجل العمليات والرقابة)
    Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
    Route::delete('/audit/clear', [AuditController::class, 'clear'])->name('audit.clear');
});
