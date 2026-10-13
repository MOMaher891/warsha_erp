@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-primary-var">إضافة عامل جديد للورشة</h1>
            <p class="theme-text-muted text-sm">تسجيل بيانات الصنايعي، نظام الاحتساب (يومي، أسبوعي، شهري)، والمعدل</p>
        </div>
        <a href="{{ route('workers.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← عودة للعمال
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 text-sm font-bold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('workers.store') }}" x-data="{ payType: '{{ old('pay_type', 'daily') }}' }" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
        @csrf

        <div class="space-y-4">
            <div>
                <label class="block text-sm font-bold mb-2">اسم العامل / الصنايعي <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="مثال: الأسطى محمود نجار، حسام مساعد" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold mb-2">رقم الهاتف</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="010XXXXXXXX" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">الرقم القومي (اختياري)</label>
                    <input type="text" name="national_id" value="{{ old('national_id') }}" placeholder="14 رقم" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold mb-2">نظام احتساب الأجر <span class="text-rose-500">*</span></label>
                    <select name="pay_type" x-model="payType" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        <option value="daily">يومية (يُحسب بعدد أيام الحضور)</option>
                        <option value="weekly">أسبوعي (راتب ثابت أسبوعياً مع خصم الغياب)</option>
                        <option value="monthly">شهري (راتب شهري ثابت)</option>
                        <option value="piece">بالقطعة (يُحسب بإجمالي القطع والأعمال المنفذة)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">
                        <span x-text="payType === 'piece' ? 'سعر القطعة الافتراضي أو 0 (ج.م)' : 'معدل الأجر (ج.م)'">معدل الأجر (ج.م)</span>
                        <span class="text-rose-500">*</span>
                    </label>
                    <input type="number" step="0.01" min="0" name="rate" value="{{ old('rate', '0') }}" required :placeholder="payType === 'piece' ? '0 أو سعر القطعة الافتراضي' : 'قيمة اليومية أو الراتب'" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-black text-emerald-600">
                    <p x-show="payType === 'piece'" class="text-xs text-amber-600 dark:text-amber-400 mt-1.5 font-medium">💡 للعامل بالقطعة: يُمكن وضع 0 إذا كان الأجر يُحدد عند تسجيل كل عمل أو تركيب.</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">تاريخ بدء العمل / التعيين</label>
                <input type="date" name="hire_date" value="{{ old('hire_date', date('Y-m-d')) }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">ملاحظات إضافية</label>
                <textarea name="notes" rows="2" class="w-full p-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">{{ old('notes') }}</textarea>
            </div>
        </div>

        <button type="submit" class="w-full h-13 btn-primary rounded-2xl font-black text-base shadow-lg shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
            <span>حفظ بيانات العامل</span>
            <span class="text-xl">✓</span>
        </button>
    </form>

</div>
@endsection
