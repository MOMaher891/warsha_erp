@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ 
    transferModalOpen: false, 
    closeDayModalOpen: false, 
    adjustModalOpen: false,
    selectedBoxId: '{{ $cashBoxes->first()?->id }}',
    selectedBoxName: '{{ $cashBoxes->first()?->name }}',
    selectedBoxBalance: '{{ $cashBoxes->first()?->balance ?? 0 }}',
    openAdjust(id, name, balance) {
        this.selectedBoxId = id;
        this.selectedBoxName = name;
        this.selectedBoxBalance = balance;
        this.adjustModalOpen = true;
    }
}">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary-var">الخزينة والمصروفات والسيولة</h1>
            <p class="theme-text-muted text-sm">متابعة الأرصدة النقدية، سجل الحركات الموحد، تحويلات الصناديق، وتقفيل اليومية</p>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('treasury.expense.create') }}" class="h-11 px-5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>تسجيل مصروف فوري</span>
            </a>
            <div class="grid grid-cols-3 gap-2 sm:flex sm:items-center">
                <button @click="openAdjust('{{ $cashBoxes->first()?->id }}', '{{ addslashes($cashBoxes->first()?->name ?? '') }}', '{{ $cashBoxes->first()?->balance ?? 0 }}')" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-emerald-600 dark:text-emerald-400 border theme-border h-11 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-xs whitespace-nowrap">
                    <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    <span>تسوية / تعديل رصيد</span>
                </button>
                <button @click="transferModalOpen = true" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-11 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-xs whitespace-nowrap">
                    <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    <span>تحويل صناديق</span>
                </button>
                <button @click="closeDayModalOpen = true" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-11 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-xs whitespace-nowrap">
                    <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>إقفال اليومية</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Summary Metrics & Cash Boxes -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-6 rounded-3xl theme-bg-surface border theme-border flex items-center justify-between">
            <div>
                <span class="text-xs font-bold theme-text-muted">إجمالي السيولة النقدية</span>
                <p class="text-3xl font-black text-emerald-600 mt-1">{{ format_money($totalCash) }}</p>
                <span class="text-xs theme-text-muted mt-1 block">في جميع الخزائن والحسابات</span>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 flex items-center justify-center text-2xl font-black">
                🏦
            </div>
        </div>

        <div class="p-6 rounded-3xl theme-bg-surface border theme-border flex items-center justify-between">
            <div>
                <span class="text-xs font-bold theme-text-muted">وارد اليوم (المقبوضات)</span>
                <p class="text-3xl font-black text-blue-600 mt-1">+{{ format_money($todayIncome) }}</p>
                <span class="text-xs theme-text-muted mt-1 block">تحصيلات مبيعات وأقساط</span>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 flex items-center justify-center text-2xl font-black">
                📥
            </div>
        </div>

        <div class="p-6 rounded-3xl theme-bg-surface border theme-border flex items-center justify-between">
            <div>
                <span class="text-xs font-bold theme-text-muted">منصرف اليوم (المصروفات)</span>
                <p class="text-3xl font-black text-rose-600 mt-1">-{{ format_money($todayExpense) }}</p>
                <span class="text-xs theme-text-muted mt-1 block">مصاريف ورواتب وسداد موردين</span>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center text-2xl font-black">
                📤
            </div>
        </div>
    </div>

    <!-- Active Cash Boxes Cards -->
    <div class="space-y-3">
        <div class="flex items-center justify-between">
            <h3 class="text-sm font-black theme-text-muted uppercase tracking-wider">أرصدة الصناديق والخزائن الحالية</h3>
            <span class="text-xs font-bold theme-text-muted hidden sm:inline">انقر على "تعديل الرصيد" أو أيقونة ✏️ لتحديث رصيد أي حساب فوراً</span>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($cashBoxes as $box)
                <div class="p-5 rounded-3xl theme-bg-surface border theme-border relative group hover:border-emerald-500/40 transition-all shadow-xs">
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-bold text-sm truncate" title="{{ $box->name }}">{{ $box->name }}</span>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="text-xs px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted font-bold">
                                {{ match($box->type) { 'bank_account' => 'بنك', 'wallet' => 'محفظة', default => 'درج نقدية' } }}
                            </span>
                            <button type="button" 
                                    @click="openAdjust('{{ $box->id }}', '{{ addslashes($box->name) }}', '{{ (float)$box->balance }}')" 
                                    class="p-1 rounded-lg text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition-all" 
                                    title="تعديل رصيد {{ $box->name }}">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            </button>
                        </div>
                    </div>
                    <div class="flex items-baseline justify-between mt-2">
                        <p class="text-2xl font-black text-slate-800 dark:text-slate-100">{{ format_money($box->balance) }}</p>
                        <button type="button" 
                                @click="openAdjust('{{ $box->id }}', '{{ addslashes($box->name) }}', '{{ (float)$box->balance }}')" 
                                class="text-xs font-bold text-emerald-600 hover:text-emerald-700 hover:underline flex items-center gap-1">
                            <span>تعديل الرصيد ✎</span>
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    </div>


    <!-- Transactions Filter -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-5">
        <form method="GET" action="{{ route('treasury.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <select name="cash_box_id" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">جميع الصناديق والخزائن</option>
                    @foreach($cashBoxes as $box)
                        <option value="{{ $box->id }}" {{ request('cash_box_id') == $box->id ? 'selected' : '' }}>{{ $box->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="type" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">جميع أنواع الحركات</option>
                    <option value="income" {{ request('type') === 'income' ? 'selected' : '' }}>وارد (قبض)</option>
                    <option value="expense" {{ request('type') === 'expense' ? 'selected' : '' }}>صادر (دفع/مصروف)</option>
                    <option value="transfer_in" {{ request('type') === 'transfer_in' ? 'selected' : '' }}>تحويل وارد</option>
                    <option value="transfer_out" {{ request('type') === 'transfer_out' ? 'selected' : '' }}>تحويل صادر</option>
                </select>
            </div>
            <div>
                <input type="date" name="date" value="{{ request('date') }}" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 h-11 rounded-xl text-sm font-bold">تصفية</button>
                <a href="{{ route('treasury.index') }}" class="px-4 h-11 rounded-xl border theme-border flex items-center justify-center text-sm font-bold hover:bg-slate-100 dark:hover:bg-slate-800">إلغاء</a>
            </div>
        </form>
    </div>

    <!-- Mobile Card View (Visible on small screens) -->
    <div class="block md:hidden space-y-3">
        @forelse($transactions as $t)
            <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-xs">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-bold text-slate-500">{{ $t->transaction_number }}</span>
                            <span class="font-bold text-xs px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                {{ $t->cashBox?->name }}
                            </span>
                        </div>
                        <h4 class="font-bold text-sm mt-1 text-slate-900 dark:text-white leading-tight">
                            {{ $t->description }}
                        </h4>
                    </div>
                    <div class="text-left shrink-0">
                        <span class="font-mono text-xs theme-text-muted block">
                            {{ format_date($t->transaction_date) }}
                        </span>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs py-2 my-1 border-t theme-border pt-2">
                    <div>
                        @if($t->expenseCategory)
                            <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 font-bold text-[11px]">
                                {{ $t->expenseCategory->name }}
                            </span>
                        @else
                            <span class="theme-text-muted text-[11px]">بند عام</span>
                        @endif
                        <span class="text-slate-400 text-[10px] block mt-0.5">{{ $t->user?->name ?? 'النظام' }}</span>
                    </div>
                    <div class="text-left">
                        <span class="font-black text-base {{ in_array($t->type, ['income', 'transfer_in']) ? 'text-emerald-600' : 'text-rose-600' }}">
                            {{ in_array($t->type, ['income', 'transfer_in']) ? '+' : '-' }}{{ format_money($t->amount) }}
                        </span>
                    </div>
                </div>
            </div>
        @empty
            <div class="theme-bg-surface border theme-border rounded-2xl p-6 text-center theme-text-muted">
                لا توجد حركات نقدية مسجلة.
            </div>
        @endforelse

        <div class="p-3 theme-bg-surface border theme-border rounded-2xl">
            {{ $transactions->links() }}
        </div>
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
        <div class="mobile-scroll-hint">
            <span>سجل حركات الخزينة</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm min-w-[700px]">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-4 px-4">رقم الحركة</th>
                        <th class="py-4 px-4">التاريخ</th>
                        <th class="py-4 px-4">الصندوق</th>
                        <th class="py-4 px-4 cell-wrap">البيان والتفاصيل</th>
                        <th class="py-4 px-4">بند المصروف</th>
                        <th class="py-4 px-4">المبلغ</th>
                        <th class="py-4 px-4">المسؤول</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($transactions as $t)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3 px-4 font-mono font-bold text-xs">{{ $t->transaction_number }}</td>
                            <td class="py-3 px-4 font-mono text-xs">{{ format_date($t->transaction_date) }}</td>
                            <td class="py-3 px-4 font-bold">{{ $t->cashBox?->name }}</td>
                            <td class="py-3 px-4 font-medium cell-wrap">{{ $t->description }}</td>
                            <td class="py-3 px-4 text-xs">
                                @if($t->expenseCategory)
                                    <span class="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">
                                        {{ $t->expenseCategory->name }}
                                    </span>
                                @else
                                    <span class="theme-text-muted">—</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-black">
                                @if(in_array($t->type, ['income', 'transfer_in']))
                                    <span class="text-emerald-600">+{{ format_money($t->amount) }}</span>
                                @else
                                    <span class="text-rose-600">-{{ format_money($t->amount) }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-xs theme-text-muted">{{ $t->user?->name ?? 'النظام' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center theme-text-muted">لا توجد حركات نقدية مسجلة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t theme-border">
            {{ $transactions->links() }}
        </div>
    </div>

    <!-- TRANSFER MODAL -->
    <div x-show="transferModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="transferModalOpen = false">
            <h3 class="text-lg font-black text-primary-var">تحويل نقدية بين الصناديق</h3>
            
            <form action="{{ route('treasury.transfer') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">التحويل من صندوق <span class="text-rose-500">*</span></label>
                    <select name="from_cash_box_id" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        @foreach($cashBoxes as $box)
                            <option value="{{ $box->id }}">{{ $box->name }} (رصيد: {{ format_money($box->balance) }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">التحويل إلى صندوق <span class="text-rose-500">*</span></label>
                    <select name="to_cash_box_id" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        @foreach($cashBoxes as $box)
                            <option value="{{ $box->id }}">{{ $box->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">المبلغ المحول (ج.م) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-base font-black text-amber-600">
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات التحويل</label>
                    <input type="text" name="notes" placeholder="توريد إيراد للبنك، سحب مصروفات للدرج..." class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 h-12 rounded-xl font-bold text-sm">تأكيد التحويل</button>
                    <button type="button" @click="transferModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- DAILY CLOSING MODAL -->
    <div x-show="closeDayModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="closeDayModalOpen = false">
            <h3 class="text-lg font-black text-slate-800 dark:text-slate-100">إقفال يومية الصندوق وفحص الفروقات</h3>
            
            <form action="{{ route('treasury.close_day') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">اختر الصندوق المراد إقفاله <span class="text-rose-500">*</span></label>
                    <select name="cash_box_id" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        @foreach($cashBoxes as $box)
                            <option value="{{ $box->id }}">{{ $box->name }} (الرصيد الدفتري: {{ format_money($box->balance) }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">تاريخ اليومية</label>
                    <input type="date" name="closing_date" value="{{ date('Y-m-d') }}" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">الرصيد الفعلي المعدود بالدرج (ج.م) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" name="actual_balance" required placeholder="المبلغ الموجود في الدرج فعلياً" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-base font-black text-emerald-600">
                    <p class="text-xs theme-text-muted mt-1">سيقوم النظام آلياً باحتساب الفرق (عجز أو زيادة) مقارنة بالرصيد الدفتري</p>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات الإقفال</label>
                    <input type="text" name="notes" placeholder="تم الجرد بحضور مسؤول الوردية..." class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="w-full h-12 rounded-xl font-bold text-sm bg-slate-800 hover:bg-slate-900 text-white">إقفال اليومية وحفظ الفحص</button>
                    <button type="button" @click="closeDayModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ADJUST BALANCE MODAL -->
    <div x-show="adjustModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="adjustModalOpen = false">
            <div class="flex items-center justify-between border-b theme-border pb-3">
                <div class="flex items-center gap-2">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 flex items-center justify-center font-bold text-lg">
                        ✏️
                    </div>
                    <h3 class="text-lg font-black text-primary-var">تعديل وتسوية رصيد الحساب</h3>
                </div>
                <button type="button" @click="adjustModalOpen = false" class="text-slate-400 hover:text-slate-600 text-xl font-bold">✕</button>
            </div>
            
            <form action="{{ route('treasury.adjust_balance') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">اختر الصندوق أو الحساب <span class="text-rose-500">*</span></label>
                    <select name="cash_box_id" x-model="selectedBoxId" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        @foreach($cashBoxes as $box)
                            <option value="{{ $box->id }}">{{ $box->name }} (الرصيد المسجل: {{ format_money($box->balance) }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">المبلغ / الرصيد الفعلي الجديد (ج.م) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0" name="new_balance" required placeholder="أدخل الرصيد الجديد..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-base font-black text-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500">
                    <p class="text-xs theme-text-muted mt-1 leading-relaxed">
                        أدخل المبلغ الفعلي الموجود في حسابك (مثلاً داخل إنستاباي أو المحفظة أو الدرج). سيقوم النظام بتحديث الرصيد وتسجيل الفارق محاسبياً.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">سبب التعديل / ملاحظات</label>
                    <input type="text" name="reason" placeholder="مثال: رصيد افتتاحي / مطابقة رصيد إنستاباي الفعلي" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 h-12 rounded-xl font-bold text-sm">حفظ وتعديل الرصيد ✓</button>
                    <button type="button" @click="adjustModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

