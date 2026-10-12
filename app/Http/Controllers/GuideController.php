<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\WorkOrder;
use App\Models\Customer;
use App\Models\Worker;
use App\Models\CashBox;

class GuideController extends Controller
{
    /**
     * Display the interactive workshop guide and workflow simulator.
     */
    public function index()
    {
        $ordersCount = WorkOrder::count();
        $customersCount = Customer::count();
        $workersCount = Worker::count();
        $cashBoxesCount = CashBox::count();

        return view('guide.index', compact('ordersCount', 'customersCount', 'workersCount', 'cashBoxesCount'));
    }
}
