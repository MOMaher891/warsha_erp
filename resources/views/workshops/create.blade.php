@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-primary-var">إضافة ورشة خارجية (مقاول باطن)</h1>
            <p class="theme-text-muted text-sm">تسجيل بيانات ورشة مساعدة (خراطة، دهانات، تنجيد، أويمة) والرصيد الافتتاحي</p>
        </div>
        <a href="{{ route('workshops.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← عودة للورش
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 text-sm font-bold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('workshops.store') }}" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
        @csrf

        <div class="space-y-4">
            <div>
                <label class="block text-sm font-bold mb-2">اسم الورشة أو صاحبها <span class="text-rose-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required autofocus placeholder="مثال: ورشة الإخلاص للخراطة، الأسطى حسن دهانات" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold mb-2">التخصص</label>
                    <input type="text" name="specialty" value="{{ old('specialty') }}" placeholder="خراطة، دهان أستر، أويمة، تنجيد..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">رقم الهاتف</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="010XXXXXXXX" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-bold mb-2">العنوان / مكان الورشة</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="المنطقة الصناعية، العنوان..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">الرصيد الافتتاحي (ج.م)</label>
                    <input type="number" step="0.01" name="opening_balance" value="{{ old('opening_balance', 0) }}" placeholder="0.00" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <p class="text-xs theme-text-muted mt-1">موجب = مستحق للورشة (له علينا)</p>
                </div>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">ملاحظات إضافية</label>
                <textarea name="notes" rows="2" class="w-full p-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">{{ old('notes') }}</textarea>
            </div>
        </div>

        <button type="submit" class="w-full h-13 btn-primary rounded-2xl font-black text-base shadow-lg shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
            <span>حفظ الورشة</span>
            <span class="text-xl">✓</span>
        </button>
    </form>

</div>
@endsection
