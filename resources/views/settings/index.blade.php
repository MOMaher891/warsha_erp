@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ 
    activeTab: (new URLSearchParams(window.location.search)).get('tab') || 'branding',
    editModal: {
        open: false,
        type: '',
        actionUrl: '',
        name: '',
        extra: '',
        title: '',
        balance: ''
    },
    openEdit(type, url, name, extra, title, balance = '') {
        this.editModal = {
            open: true,
            type: type,
            actionUrl: url,
            name: name,
            extra: extra || '',
            title: title,
            balance: balance !== '' ? balance : ''
        };
    }
}">


    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary-var">إعدادات النظام وتحكم المالك</h1>
            <p class="theme-text-muted text-sm">تخصيص الهوية، الألوان، أرقام التواصل، الفواتير، والقوائم المنسدلة بدون تعديل أي كود</p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('profile.show') }}" class="px-4 py-2 rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/20 hover:bg-amber-500/20 text-xs font-bold transition-all">
                👤 الملف الشخصي وكلمة المرور
            </a>
            <form action="{{ route('settings.reset_colors') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2 rounded-xl border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition-all">
                    🔄 استعادة الألوان الافتراضية
                </button>
            </form>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex overflow-x-auto gap-2 border-b theme-border pb-2 text-sm font-bold">
        <button @click="activeTab = 'branding'" :class="activeTab === 'branding' ? 'bg-amber-500 text-white' : 'theme-bg-surface theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2.5 rounded-xl transition-all shrink-0">
            🏢 الهوية والمعرض
        </button>
        <button @click="activeTab = 'colors'" :class="activeTab === 'colors' ? 'bg-amber-500 text-white' : 'theme-bg-surface theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2.5 rounded-xl transition-all shrink-0">
            🎨 ألوان الثيم (معاينة حية)
        </button>
        <button @click="activeTab = 'contacts'" :class="activeTab === 'contacts' ? 'bg-amber-500 text-white' : 'theme-bg-surface theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2.5 rounded-xl transition-all shrink-0">
            📞 الهواتف وواتساب
        </button>
        <button @click="activeTab = 'invoices'" :class="activeTab === 'invoices' ? 'bg-amber-500 text-white' : 'theme-bg-surface theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2.5 rounded-xl transition-all shrink-0">
            🧾 طباعة الفواتير والبونات
        </button>
        <button @click="activeTab = 'lists'" :class="activeTab === 'lists' ? 'bg-amber-500 text-white' : 'theme-bg-surface theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2.5 rounded-xl transition-all shrink-0">
            📑 إدارة القوائم المنسدلة
        </button>
        <button @click="activeTab = 'profile'" :class="activeTab === 'profile' ? 'bg-amber-500 text-white' : 'theme-bg-surface theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2.5 rounded-xl transition-all shrink-0">
            🔐 حسابي وكلمة المرور
        </button>
        <button @click="activeTab = 'users'" :class="activeTab === 'users' ? 'bg-amber-500 text-white' : 'theme-bg-surface theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'" class="px-4 py-2.5 rounded-xl transition-all shrink-0">
            👤 المستخدمون والأدوار
        </button>
    </div>

    <!-- TAB 1: BRANDING -->
    <div x-show="activeTab === 'branding'" class="space-y-6">
        <form action="{{ route('settings.update') }}" method="POST" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
            @csrf
            <h3 class="text-lg font-black text-amber-600 border-b theme-border pb-3">بيانات المعرض والورشة</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold mb-2">اسم المعرض والورشة (الاسم التجاري)</label>
                    <input type="text" name="business_name" value="{{ setting('business_name', setting('site_name', 'ورشة ومعرض الأثاث الراقي')) }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold" placeholder="مثال: ورشة ومعرض الإخلاص">
                    <p class="text-xs theme-text-muted mt-1.5">الاسم الرئيسي الذي يظهر بأعلى القائمة الجانبية، الفواتير، التقارير، وصفحة الدخول</p>
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">الوصف الفرعي (أسفل الاسم في القائمة)</label>
                    <input type="text" name="site_subtitle" value="{{ setting('site_subtitle', 'نظام إدارة المعرض والورشة') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold" placeholder="مثال: نظام إدارة المعرض والورشة">
                    <p class="text-xs theme-text-muted mt-1.5">النص الصغير التعريفي المعروض أسفل الاسم مباشرة في القائمة الجانبية</p>
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">أيقونة أو رمز الشعار (إيموجي)</label>
                    <div class="flex items-center gap-3">
                        <input type="text" name="site_icon" value="{{ setting('site_icon', '🪑') }}" class="w-24 h-12 px-3 text-center text-xl rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 font-bold" maxlength="8">
                        <div class="flex items-center gap-1.5 flex-wrap">
                            @foreach(['🪑', '🛋️', '🪵', '🏭', '🔨', '🚪', '📐'] as $iconOption)
                                <button type="button" onclick="document.querySelector('input[name=site_icon]').value = '{{ $iconOption }}'" class="w-9 h-9 rounded-lg border theme-border hover:bg-amber-500/10 hover:border-amber-500 transition-colors flex items-center justify-center text-base cursor-pointer">
                                    {{ $iconOption }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    <p class="text-xs theme-text-muted mt-1.5">الأيقونة الظاهرة بجانب اسم الورشة في أعلى القائمة الجانبية</p>
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">الرقم الضريبي (اختياري)</label>
                    <input type="text" name="tax_number" value="{{ setting('tax_number', '') }}" placeholder="مثال: 123-456-789" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">عنوان المقر / المعرض</label>
                    <input type="text" name="address" value="{{ setting('address', 'القاهرة، جمهورية مصر العربية') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">مواعيد وساعات العمل</label>
                    <input type="text" name="working_hours" value="{{ setting('working_hours', 'يومياً من 9:00 صباحاً حتى 10:00 مساءً') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold mb-2">نص صفحة تسجيل الدخول الترحيبي</label>
                    <input type="text" name="login_subtitle" value="{{ setting('login_subtitle', 'مرحباً بك! يرجى تسجيل الدخول لمتابعة العمل') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
            </div>

            <button type="submit" class="btn-primary px-8 h-12 rounded-xl font-black text-sm shadow-md">حفظ التغييرات</button>
        </form>
    </div>

    <!-- TAB 2: LIVE COLORS -->
    <div x-show="activeTab === 'colors'" class="space-y-6" x-data="{ primaryColor: '{{ setting('color_primary', '#d97706') }}' }">
        <form action="{{ route('settings.update') }}" method="POST" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
            @csrf
            <h3 class="text-lg font-black text-amber-600 border-b theme-border pb-3">ألوان النظام والمظهر العام</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 items-center">
                <div>
                    <label class="block text-sm font-bold mb-2">اللون الرئيسي للنظام (Primary Color)</label>
                    <div class="flex items-center gap-3">
                        <input type="color" x-model="primaryColor" name="color_primary" class="w-16 h-12 rounded-xl border theme-border cursor-pointer">
                        <input type="text" x-model="primaryColor" class="h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-mono font-bold w-36">
                    </div>
                    <p class="text-xs theme-text-muted mt-2">يؤثر هذا اللون على الأزرار والشريط الجانبي والترويسات والتصدير فوراً</p>
                </div>

                <!-- LIVE PREVIEW CARD -->
                <div class="p-6 rounded-2xl border theme-border bg-slate-50 dark:bg-slate-800/50 space-y-3">
                    <span class="text-xs font-bold theme-text-muted uppercase">معاينة حية للمظهر الجديد:</span>
                    <div class="flex items-center gap-3">
                        <button type="button" :style="'background-color:' + primaryColor" class="text-white px-5 py-2.5 rounded-xl font-bold text-sm shadow-md">
                            زر رئيسي
                        </button>
                        <span :style="'color:' + primaryColor" class="font-black text-base">نص بارز وعنوان</span>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-primary px-8 h-12 rounded-xl font-black text-sm shadow-md">تطبيق الألوان الجديدة</button>
        </form>
    </div>

    <!-- TAB 3: CONTACTS & WHATSAPP -->
    <div x-show="activeTab === 'contacts'" class="space-y-6">
        <form action="{{ route('settings.update') }}" method="POST" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
            @csrf
            <h3 class="text-lg font-black text-amber-600 border-b theme-border pb-3">أرقام الهواتف والواتساب للتواصل والفواتير</h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-bold mb-2">رقم الهاتف الرئيسي</label>
                    <input type="text" name="phone" value="{{ setting('phone', '01000000000') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">رقم هاتف إضافي / إدارة المبيعات</label>
                    <input type="text" name="phone_secondary" value="{{ setting('phone_secondary', '01100000000') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">رقم الواتساب الرسمي (لإرسال الفواتير والتذكير)</label>
                    <input type="text" name="whatsapp_number" value="{{ setting('whatsapp_number', '01200000000') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">صفحة فيسبوك</label>
                    <input type="text" name="social_facebook" value="{{ setting('social_facebook', '') }}" placeholder="https://facebook.com/..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">صفحة إنستغرام</label>
                    <input type="text" name="social_instagram" value="{{ setting('social_instagram', '') }}" placeholder="https://instagram.com/..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">رابط خرائط جوجل (Google Maps)</label>
                    <input type="text" name="google_maps_link" value="{{ setting('google_maps_link', '') }}" placeholder="https://maps.google.com/..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
            </div>

            <button type="submit" class="btn-primary px-8 h-12 rounded-xl font-black text-sm shadow-md">حفظ وسائل التواصل</button>
        </form>
    </div>

    <!-- TAB 4: INVOICES & PRINTING -->
    <div x-show="activeTab === 'invoices'" class="space-y-6">
        <form action="{{ route('settings.update') }}" method="POST" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
            @csrf
            <h3 class="text-lg font-black text-amber-600 border-b theme-border pb-3">إعدادات الفاتورة والإيصالات والطباعة</h3>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold mb-2">نوع الطباعة الافتراضي</label>
                    <select name="invoice_paper_size" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        <option value="a4" {{ setting('invoice_paper_size') === 'a4' ? 'selected' : '' }}>ورق قياسي A4</option>
                        <option value="80mm" {{ setting('invoice_paper_size') === '80mm' ? 'selected' : '' }}>بون حراري 80mm</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-bold mb-2">بادئة رقم أمر الشغل (Prefix)</label>
                    <input type="text" name="order_number_prefix" value="{{ setting('order_number_prefix', 'ORD') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold mb-2">شروط وأحكام الفاتورة (Terms & Conditions)</label>
                    <textarea name="invoice_terms" rows="3" class="w-full p-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">{{ setting('invoice_terms', 'المعاينة عند الاستلام، ولا يتم تسليم المنتجات إلا بعد سداد كامل الحساب المستحق.') }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold mb-2">تذييل الإيصال الحراري (Footer text)</label>
                    <input type="text" name="invoice_footer" value="{{ setting('invoice_footer', 'شكراً لتعاملكم مع ورشة ومعرض الأثاث!') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
            </div>

            <button type="submit" class="btn-primary px-8 h-12 rounded-xl font-black text-sm shadow-md">حفظ إعدادات الطباعة</button>
        </form>
    </div>

    <!-- TAB 5: DROPDOWN LISTS MANAGEMENT -->
    <div x-show="activeTab === 'lists'" class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Expense Categories -->
            <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <h4 class="font-black text-base text-amber-600 flex items-center gap-2">
                        <span>💸</span>
                        <span>بنود وفئات المصروفات</span>
                    </h4>
                    <span class="text-xs theme-text-muted font-bold">({{ count($expenseCategories) }} بند)</span>
                </div>
                <form action="{{ route('settings.add_expense_category') }}" method="POST" class="flex gap-2">
                    @csrf
                    <input type="text" name="name" required placeholder="اسم بند المصروف..." class="flex-1 h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <button type="submit" class="btn-primary px-4 h-11 rounded-xl text-sm font-bold">+ إضافة</button>
                </form>
                <div class="flex flex-wrap gap-2 pt-2">
                    @forelse($expenseCategories as $cat)
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold border border-slate-200 dark:border-slate-700/60 shadow-2xs group hover:border-amber-400/50 transition-all">
                            <span>{{ $cat->name }}</span>
                            <div class="flex items-center gap-1 ps-1.5 border-s border-slate-300 dark:border-slate-700">
                                <button type="button" 
                                        @click="openEdit('expense_category', '{{ route('settings.update_expense_category', $cat) }}', '{{ addslashes($cat->name) }}', '', 'تعديل بند المصروف')" 
                                        class="p-0.5 text-slate-400 hover:text-amber-600 transition-colors" 
                                        title="تعديل">
                                    ✏️
                                </button>
                                <form action="{{ route('settings.delete_expense_category', $cat) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف بند المصروف [{{ addslashes($cat->name) }}]؟')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-0.5 text-slate-400 hover:text-rose-600 transition-colors" title="حذف">
                                        ✕
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs theme-text-muted italic">لا توجد بنود مصروفات مضافة حالياً.</p>
                    @endforelse
                </div>
            </div>

            <!-- Inventory Categories -->
            <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <h4 class="font-black text-base text-purple-600 flex items-center gap-2">
                        <span>📦</span>
                        <span>فئات وتصنيفات المخزن</span>
                    </h4>
                    <span class="text-xs theme-text-muted font-bold">({{ count($itemCategories) }} فئة)</span>
                </div>
                <form action="{{ route('settings.add_item_category') }}" method="POST" class="flex gap-2">
                    @csrf
                    <input type="text" name="name" required placeholder="اسم فئة المخزن..." class="flex-1 h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <button type="submit" class="btn-primary px-4 h-11 rounded-xl text-sm font-bold">+ إضافة</button>
                </form>
                <div class="flex flex-wrap gap-2 pt-2">
                    @forelse($itemCategories as $icat)
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 text-xs font-bold border border-purple-200 dark:border-purple-800/60 shadow-2xs group hover:border-purple-400/50 transition-all">
                            <span>{{ $icat->name }}</span>
                            <div class="flex items-center gap-1 ps-1.5 border-s border-purple-200 dark:border-purple-800">
                                <button type="button" 
                                        @click="openEdit('item_category', '{{ route('settings.update_item_category', $icat) }}', '{{ addslashes($icat->name) }}', '', 'تعديل فئة المخزن')" 
                                        class="p-0.5 text-purple-400 hover:text-purple-800 dark:hover:text-white transition-colors" 
                                        title="تعديل">
                                    ✏️
                                </button>
                                <form action="{{ route('settings.delete_item_category', $icat) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف فئة المخزن [{{ addslashes($icat->name) }}]؟')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-0.5 text-purple-400 hover:text-rose-600 transition-colors" title="حذف">
                                        ✕
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs theme-text-muted italic">لا توجد فئات للمخزن مضافة حالياً.</p>
                    @endforelse
                </div>
            </div>

            <!-- Units -->
            <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <h4 class="font-black text-base text-blue-600 flex items-center gap-2">
                        <span>📏</span>
                        <span>وحدات القياس (لوح، متر، قطعة...)</span>
                    </h4>
                    <span class="text-xs theme-text-muted font-bold">({{ count($units) }} وحدة)</span>
                </div>
                <form action="{{ route('settings.add_unit') }}" method="POST" class="flex gap-2">
                    @csrf
                    <input type="text" name="name" required placeholder="اسم الوحدة..." class="flex-1 h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <input type="text" name="symbol" placeholder="الرمز" class="w-20 h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <button type="submit" class="btn-primary px-4 h-11 rounded-xl text-sm font-bold">+ إضافة</button>
                </form>
                <div class="flex flex-wrap gap-2 pt-2">
                    @forelse($units as $u)
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 text-xs font-bold border border-blue-200 dark:border-blue-800/60 shadow-2xs group hover:border-blue-400/50 transition-all">
                            <span>{{ $u->name }} @if($u->symbol)<span class="opacity-75 font-normal">({{ $u->symbol }})</span>@endif</span>
                            <div class="flex items-center gap-1 ps-1.5 border-s border-blue-200 dark:border-blue-800">
                                <button type="button" 
                                        @click="openEdit('unit', '{{ route('settings.update_unit', $u) }}', '{{ addslashes($u->name) }}', '{{ addslashes($u->symbol ?? '') }}', 'تعديل وحدة القياس')" 
                                        class="p-0.5 text-blue-400 hover:text-blue-800 dark:hover:text-white transition-colors" 
                                        title="تعديل">
                                    ✏️
                                </button>
                                <form action="{{ route('settings.delete_unit', $u) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف وحدة القياس [{{ addslashes($u->name) }}]؟')" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-0.5 text-blue-400 hover:text-rose-600 transition-colors" title="حذف">
                                        ✕
                                    </button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs theme-text-muted italic">لا توجد وحدات قياس مضافة حالياً.</p>
                    @endforelse
                </div>
            </div>

            <!-- Cash Boxes -->
            <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4 shadow-sm">
                <div class="flex items-center justify-between">
                    <h4 class="font-black text-base text-emerald-600 flex items-center gap-2">
                        <span>🏦</span>
                        <span>صناديق وخزائن النقدية</span>
                    </h4>
                    <span class="text-xs theme-text-muted font-bold">({{ count($cashBoxes) }} صندوق/خزينة)</span>
                </div>
                <form action="{{ route('settings.add_cash_box') }}" method="POST" class="flex gap-2">
                    @csrf
                    <input type="text" name="name" required placeholder="اسم الصندوق أو البنك..." class="flex-1 h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <button type="submit" class="btn-primary px-4 h-11 rounded-xl text-sm font-bold">+ إضافة</button>
                </form>
                <div class="space-y-2 pt-2">
                    @forelse($cashBoxes as $box)
                        <div class="flex items-center justify-between p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700/60 text-xs font-bold transition-all hover:border-emerald-400/50">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="text-base shrink-0">💵</span>
                                <span class="truncate">{{ $box->name }}</span>
                                <div class="flex items-center gap-1 ps-2 border-s border-slate-300 dark:border-slate-700 shrink-0">
                                    <button type="button" 
                                            @click="openEdit('cash_box', '{{ route('settings.update_cash_box', $box) }}', '{{ addslashes($box->name) }}', '', 'تعديل صندوق الخزينة', '{{ (float)$box->balance }}')" 
                                            class="p-1 text-slate-400 hover:text-amber-600 transition-colors" 
                                            title="تعديل">
                                        ✏️
                                    </button>
                                    <form action="{{ route('settings.delete_cash_box', $box) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف الصندوق [{{ addslashes($box->name) }}]؟')" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-1 text-slate-400 hover:text-rose-600 transition-colors" title="حذف">
                                            ✕
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <span class="text-emerald-600 font-extrabold text-sm shrink-0">{{ format_money($box->balance) }}</span>
                        </div>
                    @empty
                        <p class="text-xs theme-text-muted italic">لا توجد خزائن أو صناديق مضافة حالياً.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <!-- Edit Dropdown Item Modal -->
    <div x-show="editModal.open" 
         x-transition.opacity
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs" 
         style="display: none;">
        <div @click.away="editModal.open = false" 
             class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 max-w-md w-full shadow-2xl space-y-5">
            <div class="flex items-center justify-between border-b theme-border pb-3">
                <h3 class="text-lg font-black text-amber-600" x-text="editModal.title">تعديل العنصر</h3>
                <button type="button" @click="editModal.open = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">✕</button>
            </div>
            <form :action="editModal.actionUrl" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-bold mb-2">الاسم / البيان <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" x-model="editModal.name" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
                <template x-if="editModal.type === 'unit'">
                    <div>
                        <label class="block text-sm font-bold mb-2">الرمز (اختياري)</label>
                        <input type="text" name="symbol" x-model="editModal.extra" placeholder="مثال: م² أو لوح" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </template>
                <template x-if="editModal.type === 'cash_box'">
                    <div>
                        <label class="block text-sm font-bold mb-2">الرصيد الفعلي (ج.م)</label>
                        <input type="number" step="0.01" min="0" name="balance" x-model="editModal.balance" placeholder="الرصيد المالي للحساب" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                        <p class="text-xs theme-text-muted mt-1">تعديل الرصيد هنا سيقوم آلياً بعمل حركة تسوية محاسبية لحساب الصندوق.</p>
                    </div>
                </template>
                <div class="flex items-center justify-end gap-2 pt-2">

                    <button type="button" @click="editModal.open = false" class="px-5 h-11 rounded-xl border theme-border theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 text-sm font-bold">إلغاء</button>
                    <button type="submit" class="btn-primary px-6 h-11 rounded-xl text-sm font-bold shadow-md">حفظ التعديل ✓</button>
                </div>
            </form>
        </div>
    </div>

    <!-- TAB 6: MY PROFILE & PASSWORD -->
    <div x-show="activeTab === 'profile'" class="space-y-6">
        <form method="POST" action="{{ route('profile.update') }}" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
            @csrf

            <div class="border-b theme-border pb-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-lg font-black text-amber-600 flex items-center gap-2">
                        <span>👤</span>
                        <span>بياناتي الشخصية وتغيير كلمة المرور</span>
                    </h3>
                    <p class="text-xs theme-text-muted mt-1">يمكنك تحديث بيانات حسابك أو تعيين كلمة مرور جديدة لحماية الحساب</p>
                </div>
                <div class="px-3 py-1.5 rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-300 text-xs font-bold border border-amber-500/20">
                    {{ auth()->user()?->roles->first()?->name ?? 'مدير النظام / المالك' }}
                </div>
            </div>

            <!-- Profile Info -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold mb-2">اسم المستخدم <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', auth()->user()?->name) }}" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">البريد الإلكتروني <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-bold mb-2">رقم الهاتف أو الموبايل</label>
                    <input type="text" name="phone" value="{{ old('phone', auth()->user()?->phone) }}" placeholder="مثال: 01012345678" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </div>

            <!-- Password Change Section -->
            <div class="border-t theme-border pt-6 space-y-4">
                <h4 class="font-black text-base text-amber-600 flex items-center gap-2">
                    <span>🔒</span>
                    <span>تغيير كلمة المرور (اختياري)</span>
                </h4>
                <p class="text-xs theme-text-muted">اترك هذه الحقول فارغة إذا كنت لا تريد تغيير كلمة المرور الحالية</p>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="block text-sm font-bold mb-2">كلمة المرور الحالية</label>
                        <input type="password" name="current_password" placeholder="مطلوبة فقط عند التغيير" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-sm font-bold mb-2">كلمة المرور الجديدة</label>
                        <input type="password" name="password" placeholder="6 أحرف على الأقل" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-sm font-bold mb-2">تأكيد كلمة المرور الجديدة</label>
                        <input type="password" name="password_confirmation" placeholder="أعد كتابتها" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <button type="submit" class="btn-primary px-8 h-12 rounded-xl font-black text-sm shadow-md flex items-center gap-2">
                    <span>حفظ بياناتي وكلمة المرور</span>
                    <span class="text-base">✓</span>
                </button>
            </div>
        </form>
    </div>

    <!-- TAB 6: USERS AND ROLES -->
    <div x-show="activeTab === 'users'" class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-6">
        <h3 class="text-lg font-black text-amber-600 border-b theme-border pb-3">إدارة حسابات المستخدمين والصلاحيات</h3>
        
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="border-b theme-border text-xs font-black theme-text-muted">
                        <th class="py-3 px-4">اسم المستخدم</th>
                        <th class="py-3 px-4">البريد الإلكتروني</th>
                        <th class="py-3 px-4">الهاتف</th>
                        <th class="py-3 px-4">الدور / الصلاحية</th>
                        <th class="py-3 px-4">الحالة</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @foreach($users as $u)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3 px-4 font-bold">{{ $u->name }}</td>
                            <td class="py-3 px-4 font-mono text-xs">{{ $u->email }}</td>
                            <td class="py-3 px-4">{{ $u->phone ?? '—' }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300 text-xs font-bold">
                                    {{ $u->roles->first()?->name ?? 'المالك' }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-xs font-bold text-emerald-600">نشط</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
