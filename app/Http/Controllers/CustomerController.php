<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Customer;
use App\Models\CustomerPhone;
use App\Models\CustomerPriceList;
use App\Services\ReportEngine;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::with('phones')->orderBy('name');

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('code', 'like', $term)
                  ->orWhereHas('phones', fn($p) => $p->where('phone', 'like', $term));
            });
        }

        $customers = $query->paginate(15)->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'type'            => 'required|in:individual,company,workshop',
            'phone'           => 'required|string',
            'phone_secondary' => 'nullable|string',
            'address'         => 'nullable|string',
            'opening_balance' => 'nullable|numeric',
            'notes'           => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $count = Customer::count() + 1;
            $code = 'CUST-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $opening = (float) ($validated['opening_balance'] ?? 0);

            $customer = Customer::create([
                'code'            => $code,
                'name'            => $validated['name'],
                'type'            => $validated['type'],
                'address'         => $validated['address'],
                'opening_balance' => $opening,
                'balance'         => $opening,
                'notes'           => $validated['notes'],
            ]);

            // Save primary phone
            CustomerPhone::create([
                'customer_id' => $customer->id,
                'phone'       => $validated['phone'],
                'label'       => 'موبايل أساسي',
                'is_whatsapp' => $request->boolean('is_whatsapp_primary'),
            ]);

            // Save secondary phone if provided
            if (!empty($validated['phone_secondary'])) {
                CustomerPhone::create([
                    'customer_id' => $customer->id,
                    'phone'       => $validated['phone_secondary'],
                    'label'       => 'هاتف إضافي',
                    'is_whatsapp' => $request->boolean('is_whatsapp_secondary'),
                ]);
            }

            audit_log('create', 'customers', $customer, "إضافة العميل {$customer->name} برصيد افتتاحي {$opening} ج.م");
        });

        return redirect()->route('customers.index')->with('success', 'تم حفظ العميل بنجاح.');
    }

    public function show(Customer $customer, Request $request)
    {
        $customer->load(['phones', 'priceLists', 'custodyStocks']);

        // Generate customer running statement
        $reportEngine = app(ReportEngine::class);
        $from = $request->filled('from_date') ? $request->from_date : now()->subMonths(6)->toDateString();
        $to = $request->filled('to_date') ? $request->to_date : now()->toDateString();

        $statement = $reportEngine->generate('customer_statement', [
            'customer_id' => $customer->id,
            'from_date'   => $from,
            'to_date'     => $to,
        ]);

        return view('customers.show', compact('customer', 'statement', 'from', 'to'));
    }

    public function savePriceListItem(Request $request, Customer $customer)
    {
        $request->validate([
            'service_item_name' => 'required|string',
            'unit_price'        => 'required|numeric|min:0',
        ]);

        CustomerPriceList::updateOrCreate(
            ['customer_id' => $customer->id, 'service_item_name' => $request->service_item_name],
            ['unit_price' => $request->unit_price, 'notes' => $request->notes]
        );

        return back()->with('success', 'تم تحديث قائمة أسعار الشركة بنجاح.');
    }

    public function savePriceList(Request $request, Customer $customer)
    {
        return $this->savePriceListItem($request, $customer);
    }
}
