@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-rose-600">تسجيل مصروف فوري</h1>
            <p class="theme-text-muted text-sm">شاشة سريعة ومبسطة: حدد البند ← اكتب المبلغ ← حفظ</p>
        </div>
        <a href="{{ route('treasury.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← الخزينة
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 text-sm font-bold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('treasury.expense.store') }}" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6 shadow-sm">
        @csrf

        <!-- FIELD 1: CATEGORY (DROPDOWN) -->
        <div>
            <label class="block text-sm font-bold mb-2">بند المصروف <span class="text-rose-500">*</span></label>
            <select name="category_id" required class="w-full h-14 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-base font-bold">
                <option value="">-- اختر نوع المصروف --</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <!-- FIELD 2: AMOUNT (BIG INPUT) -->
        <div>
            <label class="block text-sm font-bold mb-2">المبلغ المنصرف (ج.م) <span class="text-rose-500">*</span></label>
            <input type="number" step="0.01" min="0.01" name="amount" required autofocus placeholder="0.00" class="w-full h-14 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-2xl font-black text-rose-600 focus:ring-2 focus:ring-rose-500">
        </div>

        <!-- FIELD 3: CASH BOX -->
        <div>
            <label class="block text-sm font-bold mb-2">الصندوق أو الخزينة المنصرف منها <span class="text-rose-500">*</span></label>
            <select name="cash_box_id" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                @foreach($cashBoxes as $box)
                    <option value="{{ $box->id }}">{{ $box->name }} (الرصيد: {{ format_money($box->balance) }})</option>
                @endforeach
            </select>
        </div>

        <!-- FIELD 4: OPTIONAL NOTE -->
        <div>
            <label class="block text-sm font-bold mb-2">ملاحظات / البيان (اختياري)</label>
            <input type="text" name="notes" placeholder="مثال: فاتورة كهرباء شهر أكتوبر، وجبة غداء للورشة..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
        </div>

        <button type="submit" class="w-full h-14 bg-rose-600 hover:bg-rose-700 text-white rounded-2xl font-black text-lg shadow-xl shadow-rose-600/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
            <span>تسجيل المصروف وخصمه من الخزينة</span>
            <span class="text-2xl">✓</span>
        </button>

    </form>

</div>
@endsection
