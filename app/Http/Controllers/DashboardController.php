<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WorkOrder;
use App\Models\Payment;
use App\Models\CashBox;
use App\Models\Installment;
use App\Models\Item;
use App\Models\TreasuryTransaction;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today()->toDateString();

        // Summary Cards
        $todaySales = (float) WorkOrder::whereDate('order_date', $today)
            ->where('status', '!=', 'cancelled')
            ->sum('final_amount');

        $todayCollections = (float) Payment::whereDate('payment_date', $today)
            ->whereIn('payment_type', ['order_deposit', 'order_remainder', 'installment', 'customer_opening'])
            ->sum('amount');

        $cashBalance = (float) CashBox::where('is_active', true)->sum('balance');

        $overdueInstallmentsCount = Installment::whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->where('due_date', '<', $today)
            ->count();

        $overdueInstallmentsAmount = (float) Installment::whereIn('status', ['unpaid', 'partial', 'overdue'])
            ->where('due_date', '<', $today)
            ->sum('remaining_amount');

        $lateOrdersCount = WorkOrder::whereIn('status', ['new', 'in_progress', 'ready'])
            ->where('expected_delivery_date', '<', $today)
            ->count();

        $lowStockCount = Item::where('is_active', true)
            ->whereColumn('current_stock', '<=', 'min_stock_alert')
            ->where('min_stock_alert', '>', 0)
            ->count();

        // Recent Orders
        $recentOrders = WorkOrder::with('customer')
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        // Recent Transactions
        $recentTransactions = TreasuryTransaction::with('cashBox')
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        // Chart Data: Last 7 days sales
        $salesChartLabels = [];
        $salesChartValues = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = Carbon::today()->subDays($i);
            $salesChartLabels[] = $d->locale('ar')->isoFormat('dddd');
            $val = (float) WorkOrder::whereDate('order_date', $d->toDateString())
                ->where('status', '!=', 'cancelled')
                ->sum('final_amount');
            $salesChartValues[] = $val;
        }

        // Chart Data: Orders Status Breakdown
        $ordersNew = WorkOrder::where('status', 'new')->count();
        $ordersInProgress = WorkOrder::where('status', 'in_progress')->count();
        $ordersReady = WorkOrder::where('status', 'ready')->count();
        $ordersDelivered = WorkOrder::where('status', 'delivered')->count();

        return view('dashboard.index', compact(
            'todaySales',
            'todayCollections',
            'cashBalance',
            'overdueInstallmentsCount',
            'overdueInstallmentsAmount',
            'lateOrdersCount',
            'lowStockCount',
            'recentOrders',
            'recentTransactions',
            'salesChartLabels',
            'salesChartValues',
            'ordersNew',
            'ordersInProgress',
            'ordersReady',
            'ordersDelivered'
        ));
    }
}
