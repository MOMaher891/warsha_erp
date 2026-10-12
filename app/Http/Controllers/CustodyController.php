<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CustodyStock;
use App\Models\CustodyMovement;
use App\Models\Customer;
use App\Services\CustodyService;

class CustodyController extends Controller
{
    protected CustodyService $custodyService;

    public function __construct(CustodyService $custodyService)
    {
        $this->custodyService = $custodyService;
    }

    public function index(Request $request)
    {
        $companies = Customer::where('type', 'company')->where('is_active', true)->orderBy('name')->get();

        $query = CustodyStock::with(['customer', 'movements.user'])->orderBy('wood_type');

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        $stocks = $query->paginate(15)->withQueryString();

        return view('custody.index', compact('stocks', 'companies'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'wood_type'   => 'required|string',
            'dimensions'  => 'nullable|string',
            'unit'        => 'required|string',
            'quantity'    => 'required|numeric|min:0.001',
            'notes'       => 'nullable|string',
        ]);

        $company = Customer::findOrFail($validated['customer_id']);

        $this->custodyService->receiveCustody(
            $company,
            $validated['wood_type'],
            $validated['dimensions'],
            $validated['unit'],
            (float) $validated['quantity'],
            $validated['notes']
        );

        return back()->with('success', 'تم استلام أمانة الخشب من الشركة وقيدها في رصيد الأمانات بنجاح.');
    }

    public function returnWood(Request $request, CustodyStock $custodyStock)
    {
        $validated = $request->validate([
            'quantity' => 'required|numeric|min:0.001|max:' . $custodyStock->remaining_qty,
            'notes'    => 'nullable|string',
        ]);

        $this->custodyService->returnToCompany($custodyStock, (float) $validated['quantity'], $validated['notes']);

        return back()->with('success', 'تم إرجاع الخشب المتبقي للشركة وخصمه من رصيد الأمانة بنجاح.');
    }

    public function recordWaste(Request $request, CustodyStock $custodyStock)
    {
        $validated = $request->validate([
            'quantity' => 'required|numeric|min:0.001|max:' . $custodyStock->remaining_qty,
            'notes'    => 'nullable|string',
        ]);

        $this->custodyService->recordWaste($custodyStock, (float) $validated['quantity'], $validated['notes']);

        return back()->with('success', 'تم تسجيل هالك خشب الأمانة بنجاح.');
    }

    public function receive(Request $request)
    {
        return $this->store($request);
    }

    public function returnCustody(Request $request, ?CustodyStock $custodyStock = null)
    {
        if (!$custodyStock && $request->filled('custody_stock_id')) {
            $custodyStock = CustodyStock::findOrFail($request->input('custody_stock_id'));
        }
        if (!$custodyStock) {
            return back()->with('error', 'يرجى تحديد رصيد الأمانة المراد إرجاعه.');
        }
        return $this->returnWood($request, $custodyStock);
    }
}
