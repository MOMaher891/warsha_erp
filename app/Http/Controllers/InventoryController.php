<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Item;
use App\Models\ItemCategory;
use App\Models\Unit;
use App\Models\StockMovement;
use App\Models\Stocktake;
use App\Models\StocktakeItem;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    protected StockService $stockService;

    public function __construct(StockService $stockService)
    {
        $this->stockService = $stockService;
    }

    public function index(Request $request)
    {
        $categories = ItemCategory::all();
        $query = Item::with(['category', 'unit'])->orderBy('name');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->boolean('low_stock')) {
            $query->lowStock();
        }

        if ($request->filled('search')) {
            $term = '%' . $request->search . '%';
            $query->where(function($q) use ($term) {
                $q->where('name', 'like', $term)
                  ->orWhere('code', 'like', $term)
                  ->orWhere('barcode', 'like', $term);
            });
        }

        $items = $query->paginate(15)->withQueryString();
        $totalValuation = Item::where('is_active', true)->selectRaw('SUM(current_stock * cost_price) as total_val')->value('total_val') ?? 0;
        $lowStockCount = Item::where('is_active', true)->lowStock()->count();

        return view('inventory.index', compact('items', 'categories', 'totalValuation', 'lowStockCount'));
    }

    public function create()
    {
        $categories = ItemCategory::all();
        $units = Unit::all();

        return view('inventory.create', compact('categories', 'units'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'            => 'required|string|max:255',
            'category_id'     => 'required|exists:item_categories,id',
            'type'            => 'required|in:raw_material,finished_product,accessory',
            'unit_id'         => 'required|exists:units,id',
            'cost_price'      => 'required|numeric|min:0',
            'sale_price'      => 'nullable|numeric|min:0',
            'initial_stock'   => 'nullable|numeric|min:0',
            'min_stock_alert' => 'nullable|numeric|min:0',
            'barcode'         => 'nullable|string',
            'notes'           => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated) {
            $count = Item::count() + 1;
            $code = 'ITM-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $initial = (float) ($validated['initial_stock'] ?? 0);
            $cost = (float) $validated['cost_price'];

            $item = Item::create([
                'code'            => $code,
                'name'            => $validated['name'],
                'category_id'     => $validated['category_id'],
                'type'            => $validated['type'],
                'unit_id'         => $validated['unit_id'],
                'cost_price'      => $cost,
                'sale_price'      => (float) ($validated['sale_price'] ?? 0),
                'current_stock'   => $initial,
                'min_stock_alert' => (float) ($validated['min_stock_alert'] ?? 0),
                'barcode'         => $validated['barcode'],
                'notes'           => $validated['notes'],
            ]);

            if ($initial > 0) {
                StockMovement::create([
                    'item_id'        => $item->id,
                    'movement_type'  => 'purchase_in',
                    'quantity'       => $initial,
                    'unit_cost'      => $cost,
                    'total_cost'     => $initial * $cost,
                    'stock_before'   => 0,
                    'stock_after'    => $initial,
                    'reason'         => 'رصيد افتتاحي للمخزن',
                    'user_id'        => auth()->id(),
                ]);
            }

            audit_log('create', 'inventory', $item, "إضافة الصنف {$item->name} برصيد {$initial}");
        });

        return redirect()->route('inventory.index')->with('success', 'تم حفظ صنف المخزن بنجاح.');
    }

    public function show(Item $item)
    {
        $item->load(['category', 'unit', 'movements.user']);
        $movements = $item->movements()->orderBy('created_at', 'desc')->paginate(20);

        return view('inventory.show', compact('item', 'movements'));
    }

    public function stocktake()
    {
        $items = Item::with(['category', 'unit'])->where('is_active', true)->orderBy('name')->get();
        return view('inventory.stocktake', compact('items'));
    }

    public function storeStocktake(Request $request)
    {
        $validated = $request->validate([
            'date'              => 'required|date',
            'items'             => 'required|array|min:1',
            'items.*.item_id'   => 'required|exists:items,id',
            'items.*.actual_qty'=> 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $count = Stocktake::count() + 1;
            $stkNumber = 'STK-' . date('Ymd') . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

            $stocktake = Stocktake::create([
                'stocktake_number'      => $stkNumber,
                'date'                  => $validated['date'],
                'status'                => 'approved',
                'total_difference_cost' => 0,
                'notes'                 => $request->input('notes', 'جرد دوري واعتماد تسويات'),
                'created_by'            => auth()->id(),
                'approved_by'           => auth()->id(),
                'approved_at'           => now(),
            ]);

            $totalDiffCost = 0;

            foreach ($validated['items'] as $itemData) {
                $item = Item::findOrFail($itemData['item_id']);
                $systemQty = (float) $item->current_stock;
                $actualQty = (float) $itemData['actual_qty'];
                $diffQty = $actualQty - $systemQty;

                if ($diffQty != 0) {
                    $diffCost = $diffQty * (float) $item->cost_price;
                    $totalDiffCost += $diffCost;

                    StocktakeItem::create([
                        'stocktake_id'          => $stocktake->id,
                        'item_id'               => $item->id,
                        'system_qty'            => $systemQty,
                        'actual_qty'            => $actualQty,
                        'difference_qty'        => $diffQty,
                        'unit_cost'             => $item->cost_price,
                        'total_difference_cost' => $diffCost,
                    ]);

                    // Apply adjustment to stock
                    $this->stockService->recordAdjustment(
                        $item,
                        $actualQty,
                        "تسوية جردية بموجب محضر رقم {$stocktake->stocktake_number}",
                        $stocktake
                    );
                }
            }

            $stocktake->total_difference_cost = $totalDiffCost;
            $stocktake->save();

            audit_log('stocktake', 'inventory', $stocktake, "إجراء واعتماد محضر جرد رقم {$stocktake->stocktake_number} بفارق تكلفة {$totalDiffCost} ج.م");
        });

        return redirect()->route('inventory.index')->with('success', 'تم اعتماد محضر الجرد وتسوية أرصدة المخزن بنجاح.');
    }

    public function addMovement(Request $request, Item $item)
    {
        $validated = $request->validate([
            'movement_type' => 'required|in:purchase_in,waste_damage,adjustment',
            'quantity'      => 'required|numeric|min:0.01',
            'unit_cost'     => 'nullable|numeric|min:0',
            'reason'        => 'nullable|string',
        ]);

        if ($validated['movement_type'] === 'purchase_in') {
            $cost = $validated['unit_cost'] ?? $item->cost_price;
            $this->stockService->recordPurchaseIn($item, (float) $validated['quantity'], (float) $cost);
        } elseif ($validated['movement_type'] === 'waste_damage') {
            $this->stockService->recordWaste($item, (float) $validated['quantity'], $validated['reason'] ?? 'هالك / تالف');
        } elseif ($validated['movement_type'] === 'adjustment') {
            $this->stockService->recordAdjustment($item, (float) $validated['quantity'], $validated['reason'] ?? 'تسوية يدوية');
        }

        return back()->with('success', 'تم تسجيل حركة المخزن بنجاح.');
    }

    public function destroy($item)
    {
        if (!($item instanceof Item)) {
            $item = Item::findOrFail($item);
        }

        $itemName = $item->name;
        $itemCode = $item->code;

        // Safe soft-delete: hides from inventory without breaking historical relations
        $item->delete();

        audit_log('delete', 'inventory', $item, "حذف الصنف {$itemName} ({$itemCode}) من المخزن");

        return redirect()->route('inventory.index')->with('success', "تم حذف الصنف '{$itemName}' بنجاح.");
    }
}
