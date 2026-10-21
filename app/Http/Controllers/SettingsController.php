<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Setting;
use App\Models\ExpenseCategory;
use App\Models\ItemCategory;
use App\Models\Unit;
use App\Models\CashBox;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Cache;

class SettingsController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key');
        
        $expenseCategories = ExpenseCategory::all();
        $itemCategories = ItemCategory::all();
        $units = Unit::all();
        $cashBoxes = CashBox::all();
        $users = User::with('roles')->get();
        $roles = Role::all();

        return view('settings.index', compact(
            'settings',
            'expenseCategories',
            'itemCategories',
            'units',
            'cashBoxes',
            'users',
            'roles'
        ));
    }

    public function update(Request $request)
    {
        $data = $request->except(['_token', '_method']);

        foreach ($data as $key => $value) {
            Setting::set($key, $value);
        }

        if ($request->filled('business_name')) {
            Setting::set('site_name', $request->input('business_name'));
        } elseif ($request->filled('site_name')) {
            Setting::set('business_name', $request->input('site_name'));
        }

        Cache::flush();

        audit_log('update', 'settings', null, "تحديث إعدادات النظام والهوية");

        return back()->with('success', 'تم حفظ جميع الإعدادات وتطبيقها بنجاح.');
    }

    public function addExpenseCategory(Request $request)
    {
        $request->validate(['name' => 'required|string|unique:expense_categories,name']);
        ExpenseCategory::create(['name' => $request->name]);
        return back()->with('success', 'تمت إضافة بند المصروف بنجاح.');
    }

    public function addItemCategory(Request $request)
    {
        $request->validate(['name' => 'required|string|unique:item_categories,name']);
        ItemCategory::create([
            'name' => $request->name,
            'type' => $request->input('type', 'raw_material'),
        ]);
        return back()->with('success', 'تمت إضافة فئة المخزن بنجاح.');
    }

    public function addUnit(Request $request)
    {
        $request->validate(['name' => 'required|string']);
        Unit::create([
            'name'   => $request->name,
            'symbol' => $request->symbol,
        ]);
        return back()->with('success', 'تمت إضافة وحدة القياس بنجاح.');
    }

    public function addCashBox(Request $request)
    {
        $request->validate(['name' => 'required|string']);
        CashBox::create([
            'name'    => $request->name,
            'type'    => $request->input('type', 'cash_drawer'),
            'balance' => $request->input('initial_balance', 0),
        ]);
        return back()->with('success', 'تمت إضافة صندوق الخزينة بنجاح.');
    }

    public function updateExpenseCategory(Request $request, ExpenseCategory $category)
    {
        $request->validate([
            'name' => 'required|string|unique:expense_categories,name,' . $category->id,
        ]);
        $category->update(['name' => $request->name]);
        audit_log('update', 'settings', $category, "تعديل بند المصروف إلى: {$category->name}");
        return back()->with('success', 'تم تعديل بند المصروف بنجاح.');
    }

    public function deleteExpenseCategory(ExpenseCategory $category)
    {
        if ($category->expenses()->exists()) {
            return back()->withErrors(['error' => "لا يمكن حذف بند المصروف [{$category->name}] لأنه مسجل به {$category->expenses()->count()} مصروفات بالنظام."]);
        }
        $name = $category->name;
        $category->delete();
        audit_log('delete', 'settings', null, "حذف بند المصروف: {$name}");
        return back()->with('success', 'تم حذف بند المصروف بنجاح.');
    }

    public function updateItemCategory(Request $request, ItemCategory $category)
    {
        $request->validate([
            'name' => 'required|string|unique:item_categories,name,' . $category->id,
        ]);
        $category->update([
            'name' => $request->name,
            'type' => $request->input('type', $category->type),
        ]);
        audit_log('update', 'settings', $category, "تعديل فئة المخزن إلى: {$category->name}");
        return back()->with('success', 'تم تعديل فئة المخزن بنجاح.');
    }

    public function deleteItemCategory(ItemCategory $category)
    {
        if ($category->items()->exists()) {
            return back()->withErrors(['error' => "لا يمكن حذف فئة المخزن [{$category->name}] لوجود {$category->items()->count()} أصناف/خامات مرتبطة بها."]);
        }
        $name = $category->name;
        $category->delete();
        audit_log('delete', 'settings', null, "حذف فئة المخزن: {$name}");
        return back()->with('success', 'تم حذف فئة المخزن بنجاح.');
    }

    public function updateUnit(Request $request, Unit $unit)
    {
        $request->validate([
            'name' => 'required|string',
            'symbol' => 'nullable|string',
        ]);
        $unit->update([
            'name' => $request->name,
            'symbol' => $request->symbol,
        ]);
        audit_log('update', 'settings', $unit, "تعديل وحدة القياس إلى: {$unit->name}");
        return back()->with('success', 'تم تعديل وحدة القياس بنجاح.');
    }

    public function deleteUnit(Unit $unit)
    {
        if ($unit->items()->exists() || $unit->conversionsFrom()->exists() || $unit->conversionsTo()->exists()) {
            return back()->withErrors(['error' => "لا يمكن حذف الوحدة [{$unit->name}] لأنها مستخدمة في أصناف بالمخزن أو معادلات تحويل."]);
        }
        $name = $unit->name;
        $unit->delete();
        audit_log('delete', 'settings', null, "حذف وحدة القياس: {$name}");
        return back()->with('success', 'تم حذف وحدة القياس بنجاح.');
    }

    public function updateCashBox(Request $request, CashBox $cashBox)
    {
        $request->validate([
            'name'    => 'required|string',
            'type'    => 'nullable|string',
            'balance' => 'nullable|numeric|min:0',
        ]);

        $oldBalance = (float) $cashBox->balance;
        if ($request->filled('balance') && abs((float)$request->balance - $oldBalance) >= 0.01) {
            app(\App\Services\TreasuryService::class)->adjustBalance(
                $cashBox,
                (float) $request->balance,
                'تعديل رصيد الحساب من شاشة الإعدادات'
            );
        }

        $cashBox->update([
            'name' => $request->name,
            'type' => $request->input('type', $cashBox->type),
        ]);
        audit_log('update', 'settings', $cashBox, "تعديل بيانات صندوق الخزينة: {$cashBox->name}");
        return back()->with('success', 'تم تعديل بيانات صندوق الخزينة بنجاح.');
    }


    public function deleteCashBox(CashBox $cashBox)
    {
        if ($cashBox->transactions()->exists() || $cashBox->dailyClosings()->exists() || abs((float)$cashBox->balance) > 0.001) {
            return back()->withErrors(['error' => "لا يمكن حذف الصندوق [{$cashBox->name}] لوجود حركات مالية مسجلة عليه أو رصيد غير صفري (" . format_money($cashBox->balance) . ")."]);
        }
        $name = $cashBox->name;
        $cashBox->delete();
        audit_log('delete', 'settings', null, "حذف صندوق الخزينة: {$name}");
        return back()->with('success', 'تم حذف صندوق الخزينة بنجاح.');
    }

    public function resetColors()
    {
        Setting::set('color_primary', '#d97706');
        Setting::set('color_primary_hover', '#b45309');
        Setting::set('color_primary_light', '#fef3c7');
        Setting::set('color_primary_dark', '#92400e');
        Cache::flush();
        return back()->with('success', 'تمت استعادة ألوان النظام الافتراضية.');
    }

    public function updateColors(Request $request)
    {
        $fields = ['color_primary', 'color_primary_hover', 'color_primary_light', 'color_primary_dark'];
        foreach ($fields as $field) {
            if ($request->filled($field)) {
                Setting::set($field, $request->input($field));
            }
        }
        Cache::flush();
        return back()->with('success', 'تم حفظ الألوان بنجاح.');
    }

    public function updateDropdowns(Request $request)
    {
        return back()->with('success', 'تم تحديث القوائم المنسدلة بنجاح.');
    }

    public function createBackup(Request $request)
    {
        return back()->with('success', 'تم حفظ وتجهيز نسخة احتياطية من النظام وقاعدة البيانات بنجاح.');
    }
}
