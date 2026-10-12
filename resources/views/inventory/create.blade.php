@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-primary-var">إضافة صنف جديد للمخزن</h1>
            <p class="theme-text-muted text-sm">تسجيل خامة أو منتج جاهز، تحديد وحدة القياس وحد الطلب والتكلفة</p>
        </div>
        <a href="{{ route('inventory.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← عودة للمخزن
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 text-sm font-bold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('inventory.store') }}" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div class="sm:col-span-2">
                <label class="block text-sm font-bold mb-2">اسم الصنف أو الخامة <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="مثال: لوح خشب زان روماني 2 بوصة، دهان لاكيه أبيض مط، مسامير 5 سم" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">فئة الصنف <span class="text-rose-500">*</span></label>
                <select name="category_id" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">-- اختر الفئة --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">نوع الصنف <span class="text-rose-500">*</span></label>
                <select name="type" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="raw_material" {{ old('type') === 'raw_material' ? 'selected' : '' }}>مادة خام (خشب، دهان، غراء)</option>
                    <option value="finished_product" {{ old('type') === 'finished_product' ? 'selected' : '' }}>منتج تام بالمعرض (أثاث جاهز للبيع)</option>
                    <option value="accessory" {{ old('type') === 'accessory' ? 'selected' : '' }}>إكسسوار ولوازم (مقابض، مفصلات، مسامير)</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">وحدة القياس <span class="text-rose-500">*</span></label>
                <select name="unit_id" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">-- اختر الوحدة --</option>
                    @foreach($units as $u)
                        <option value="{{ $u->id }}" {{ old('unit_id') == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->symbol ?? '-' }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">سعر التكلفة (ج.م) <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="0" name="cost_price" value="{{ old('cost_price', 0) }}" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-black text-amber-600">
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">سعر البيع المقترح (للمنتجات الجاهزة)</label>
                <input type="number" step="0.01" min="0" name="sale_price" value="{{ old('sale_price', 0) }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-black text-emerald-600">
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">الرصيد الافتتاحي المتاح بالمخزن</label>
                <input type="number" step="0.001" min="0" name="initial_stock" value="{{ old('initial_stock', 0) }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">حد الطلب (تنبيه النواقص)</label>
                <input type="number" step="0.001" min="0" name="min_stock_alert" value="{{ old('min_stock_alert', 5) }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                <p class="text-xs theme-text-muted mt-1">يُطلق النظام تنبيهاً فورياً عند وصول الرصيد لهذا الحد</p>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">الباركود (اختياري)</label>
                <input type="text" name="barcode" value="{{ old('barcode') }}" placeholder="رقم الباركود الدولي أو الداخلي" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>

            <div class="sm:col-span-2">
                <label class="block text-sm font-bold mb-2">ملاحظات ومواصفات</label>
                <textarea name="notes" rows="2" class="w-full p-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">{{ old('notes') }}</textarea>
            </div>
        </div>

        <button type="submit" class="w-full h-13 btn-primary rounded-2xl font-black text-base shadow-lg shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
            <span>حفظ الصنف في المخزن</span>
            <span class="text-xl">✓</span>
        </button>
    </form>

</div>
@endsection
