<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use App\Models\Setting;
use App\Models\CashBox;
use App\Models\ExpenseCategory;
use App\Models\ItemCategory;
use App\Models\Unit;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with essential master data only.
     * All dummy / operational test data (fake orders, fake customers, fake items, fake workers, etc.) have been removed.
     */
    public function run(): void
    {
        // 1. Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // 2. Create System Permissions
        $permissions = [
            'view_dashboard',
            'manage_customers',
            'manage_orders',
            'deliver_orders',
            'manage_inventory',
            'view_costs_and_profit',
            'manage_treasury',
            'manage_expenses',
            'manage_suppliers',
            'manage_workshops',
            'manage_workers',
            'manage_payroll',
            'manage_reports',
            'manage_settings',
            'view_audit_logs',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm]);
        }

        // 3. Create Roles and Assign Permissions
        $ownerRole = Role::firstOrCreate(['name' => 'owner']);
        $ownerRole->syncPermissions(Permission::all());

        $cashierRole = Role::firstOrCreate(['name' => 'cashier']);
        $cashierRole->syncPermissions([
            'view_dashboard',
            'manage_customers',
            'manage_orders',
            'manage_treasury',
        ]);

        $storekeeperRole = Role::firstOrCreate(['name' => 'storekeeper']);
        $storekeeperRole->syncPermissions([
            'view_dashboard',
            'manage_inventory',
        ]);

        $accountantRole = Role::firstOrCreate(['name' => 'accountant']);
        $accountantRole->syncPermissions([
            'view_dashboard',
            'manage_customers',
            'manage_treasury',
            'manage_expenses',
            'manage_payroll',
            'manage_reports',
            'view_costs_and_profit',
        ]);

        // 4. Default Admin User (المالك / مدير النظام)
        $owner = User::firstOrCreate([
            'email' => 'admin@warsha.local',
        ], [
            'name'                 => 'مدير النظام (المالك)',
            'password'             => Hash::make('admin123456'),
            'phone'                => '01012345678',
            'theme_mode'           => 'light',
            'font_size'            => 'normal',
            'is_active'            => true,
            'must_change_password' => false,
        ]);
        $owner->assignRole('owner');

        // 5. System General Settings
        $settings = [
            'site_name'        => 'ورشة ومعرض الأثاث',
            'business_name'    => 'ورشة ومعرض الأثاث الراقي',
            'site_subtitle'    => 'نظام إدارة المعرض والورشة',
            'site_icon'        => '🪑',
            'phone'            => '01012345678',
            'whatsapp'         => '201012345678',
            'address'          => 'دمياط - شارع عبد الرحمن - مجمع ورش صناع الأثاث',
            'currency_symbol'  => 'ج.م',
            'tax_number'       => '',
            'invoice_header'   => 'ورشة ومعرض الأثاث المنزلي والمكتبي وتجهيز المشروعات',
            'invoice_footer'   => 'شكراً لاختياركم لنا. البضاعة المصنعة حسب الطلب لا ترد إلا في حال العيوب المصنعية.',
            'terms_conditions' => '1. يعتبر أمر الشغل نافذاً بعد سداد العربون المتفق عليه. 2. يتحمل العميل رسوم التوصيل والتركيب ما لم يتفق على خلاف ذلك. 3. المعاينة عند الاستلام ولا تسلم المنتجات إلا بعد تصفية الحساب.',
            'paper_size'       => 'A4',
            'show_logo'        => '1',
            'show_phones'      => '1',
            'theme_primary'    => '#2563eb',
            'theme_secondary'  => '#059669',
            'font_size'        => 'normal',
        ];

        foreach ($settings as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v, 'group' => 'general']);
        }

        // Dropdown Wood Types (أنواع الأخشاب الشائعة للاختيار السريع)
        Setting::updateOrCreate(
            ['key' => 'dropdown_wood_types'],
            ['value' => json_encode(['زان روماني مبخر', 'موسكي روسي درجة أولى', 'أبلكاج كوري 14مم', 'أبلكاج روسي 12مم', 'إم دي إف تايلاندي 18مم', 'قرو أمريكي طبيعي', 'سويد فلندي'], JSON_UNESCAPED_UNICODE), 'group' => 'dropdowns']
        );

        // 6. Default Cash Boxes (الخزائن والصناديق الأساسية برصيد صفر)
        CashBox::firstOrCreate(['name' => 'الخزينة الرئيسية'], [
            'type'      => 'cash_drawer',
            'balance'   => 0.00,
            'is_active' => true,
        ]);

        CashBox::firstOrCreate(['name' => 'درج كاشير المعرض'], [
            'type'      => 'cash_drawer',
            'balance'   => 0.00,
            'is_active' => true,
        ]);

        CashBox::firstOrCreate(['name' => 'محفظة إلكترونية (إنستاباي / فودافون كاش)'], [
            'type'      => 'wallet',
            'balance'   => 0.00,
            'is_active' => true,
        ]);

        // 7. Standard Expense Categories (بنود وفئات المصروفات الشائعة)
        $expCategories = [
            'إيجار الورشة والمعرض',
            'كهرباء ومياه ومرافق',
            'بوفيه ووجبات وضيافة',
            'نقل ومواصلات ومشالات',
            'وقود وبنزين وزيوت',
            'صيانة آلات ومعدات وعدد',
            'عمولات تسويق ووسطاء',
            'نثريات ومستلزمات عامة',
        ];

        foreach ($expCategories as $cName) {
            ExpenseCategory::firstOrCreate(['name' => $cName], ['is_active' => true]);
        }

        // 8. Standard Measurement Units (وحدات القياس الأساسية)
        $units = [
            ['name' => 'لوح', 'symbol' => 'لوح'],
            ['name' => 'متر مربع', 'symbol' => 'م²'],
            ['name' => 'متر طولي', 'symbol' => 'م.ط'],
            ['name' => 'قطعة', 'symbol' => 'ق'],
            ['name' => 'طقم', 'symbol' => 'طقم'],
            ['name' => 'جالون', 'symbol' => 'جالون'],
            ['name' => 'كيلو جرام', 'symbol' => 'كجم'],
        ];

        foreach ($units as $u) {
            Unit::firstOrCreate(['name' => $u['name']], ['symbol' => $u['symbol']]);
        }

        // 9. Standard Item Categories (تصنيفات أصناف المخزن)
        $itemCategories = [
            ['name' => 'أخشاب وألواح طبيعية', 'type' => 'raw_material'],
            ['name' => 'إكسسوارات ومفصلات وبويات', 'type' => 'accessory'],
            ['name' => 'غرف نوم ومعيشة جاهزة', 'type' => 'finished_product'],
            ['name' => 'سفرة وطاولات', 'type' => 'finished_product'],
            ['name' => 'مطابخ ودواليب', 'type' => 'finished_product'],
        ];

        foreach ($itemCategories as $ic) {
            ItemCategory::firstOrCreate(['name' => $ic['name']], ['type' => $ic['type']]);
        }

        audit_log('seed_data', 'system', $owner, 'تم تهيئة البيانات الأساسية للنظام بنجاح بدون بيانات تجريبية.');
    }
}
