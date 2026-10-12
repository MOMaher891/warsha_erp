@extends('layouts.app')

@section('content')
<div class="max-w-3xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-primary-var">إضافة عميل جديد</h1>
            <p class="theme-text-muted text-sm">تسجيل بيانات العميل، أرقام الهواتف، والرصيد الافتتاحي</p>
        </div>
        <a href="{{ route('customers.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← عودة للقائمة
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 text-sm font-bold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('customers.store') }}" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
        @csrf

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-bold mb-2">اسم العميل / الشركة <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="مثال: الحاج أحمد فؤاد، شركة النصر للمقاولات" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:ring-2 focus:ring-amber-500">
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">نوع العميل <span class="text-rose-500">*</span></label>
                <select name="type" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="individual" {{ old('type') === 'individual' ? 'selected' : '' }}>عميل فردي (شراء أثاث كامل)</option>
                    <option value="company" {{ old('type') === 'company' ? 'selected' : '' }}>شركة (توريد خشب أمانة + مصنعية فقط)</option>
                    <option value="workshop" {{ old('type') === 'workshop' ? 'selected' : '' }}>ورشة (أعمال تصنيع مشتركة / مصنعيات لورش زميلة)</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">رقم الهاتف الأساسي <span class="text-rose-500">*</span></label>
                <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="010XXXXXXXX" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                <label class="flex items-center gap-2 mt-2 text-xs font-semibold cursor-pointer">
                    <input type="checkbox" name="is_whatsapp_primary" value="1" checked class="w-4 h-4 rounded text-amber-600">
                    <span>الرقم مفعل عليه واتساب (لإرسال الفواتير والتذكير)</span>
                </label>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">رقم هاتف إضافي (اختياري)</label>
                <input type="text" name="phone_secondary" value="{{ old('phone_secondary') }}" placeholder="هاتف بديل أو مسؤول الاستلام" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                <label class="flex items-center gap-2 mt-2 text-xs font-semibold cursor-pointer">
                    <input type="checkbox" name="is_whatsapp_secondary" value="1" class="w-4 h-4 rounded text-amber-600">
                    <span>مفعل عليه واتساب</span>
                </label>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">العنوان ومكان التوصيل</label>
                <input type="text" name="address" value="{{ old('address') }}" placeholder="المدينة، الحي، تفاصيل العنوان" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">الرصيد الافتتاحي (ج.م)</label>
                <input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance', 0) }}" placeholder="0.00" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                <p class="text-xs theme-text-muted mt-1">موجب = مطلوب منه (عليه دين سابق)، سالب = له رصيد مسبق</p>
            </div>

            <div class="sm:col-span-2">
                <label class="block text-sm font-bold mb-2">ملاحظات إضافية عن العميل</label>
                <textarea name="notes" rows="3" placeholder="أي تفاصيل خاصة أو متطلبات محددة..." class="w-full p-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">{{ old('notes') }}</textarea>
            </div>
        </div>

        <button type="submit" class="w-full h-13 btn-primary rounded-2xl font-black text-base shadow-lg shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
            <span>حفظ العميل والبدء</span>
            <span class="text-xl">✓</span>
        </button>
    </form>

</div>
@endsection
