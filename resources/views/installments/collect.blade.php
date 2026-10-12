@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-primary-var">تحصيل دفعة أو عربون (قبض نقدية)</h1>
            <p class="theme-text-muted text-sm">استلام نقدية من عميل، ترحيلها للخزينة، وتحديث الرصيد التراكمي آلياً</p>
        </div>
        <a href="{{ route('installments.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← الأقساط
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 text-sm font-bold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('installments.record_payment') }}" class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6 shadow-sm">
        @csrf

        <div>
            <label class="block text-sm font-bold mb-2">العميل المستلم منه <span class="text-rose-500">*</span></label>
            <select name="customer_id" required class="w-full h-13 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-base font-bold">
                <option value="">-- اختر العميل من القائمة --</option>
                @foreach($customers as $c)
                    <option value="{{ $c->id }}" {{ (old('customer_id') == $c->id || $selectedCustomerId == $c->id) ? 'selected' : '' }}>
                        {{ $c->name }} (رصيده: {{ format_money($c->balance) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-bold mb-2">ربط بأمر شغل محدد (اختياري)</label>
            <select name="work_order_id" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                <option value="">-- دفعة عامة على الحساب (غير مرتبطة بأمر محدد) --</option>
                @foreach($orders as $o)
                    <option value="{{ $o->id }}" {{ (old('work_order_id') == $o->id || $selectedOrderId == $o->id) ? 'selected' : '' }}>
                        {{ $o->order_number }} - {{ $o->customer?->name }} (متبقي: {{ format_money($o->remaining_amount) }})
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="block text-sm font-bold mb-2">المبلغ المحصل (ج.م) <span class="text-rose-500">*</span></label>
            <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount') }}" required placeholder="0.00" class="w-full h-14 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-2xl font-black text-emerald-600 focus:ring-2 focus:ring-emerald-500">
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-bold mb-2">الصندوق أو الخزينة المستلمة <span class="text-rose-500">*</span></label>
                <select name="cash_box_id" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    @foreach($cashBoxes as $box)
                        <option value="{{ $box->id }}">{{ $box->name }} (رصيدها: {{ format_money($box->balance) }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold mb-2">طريقة السداد <span class="text-rose-500">*</span></label>
                <select name="payment_method" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="cash">نقدي (كاش في الدرج)</option>
                    <option value="bank_transfer">تحويل بنكي</option>
                    <option value="wallet">محفظة إلكترونية (إنستاباي / فودافون كاش)</option>
                    <option value="cheque">شيك بنكي</option>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold mb-2">تاريخ التحصيل</label>
            <input type="date" name="payment_date" value="{{ date('Y-m-d') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
        </div>

        <div>
            <label class="block text-sm font-bold mb-2">ملاحظات التحصيل والبيان</label>
            <input type="text" name="notes" placeholder="عربون طلب صالون، دفعة أسبوعية..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
        </div>

        <button type="submit" class="w-full h-14 bg-emerald-600 hover:bg-emerald-700 text-white rounded-2xl font-black text-lg shadow-xl shadow-emerald-600/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
            <span>تأكيد استلام المبلغ وإصدار الإيصال</span>
            <span class="text-2xl">✓</span>
        </button>

    </form>

</div>
@endsection
