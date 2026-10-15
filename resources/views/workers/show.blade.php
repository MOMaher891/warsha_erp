@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ advanceModalOpen: false, installModalOpen: false, deductionModalOpen: false, bonusModalOpen: false }">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                <h1 class="text-xl sm:text-2xl font-black text-primary-var">{{ $worker->name }}</h1>
                <span class="px-2.5 py-1 rounded-xl text-xs font-bold whitespace-nowrap {{ $worker->pay_type === 'piece' ? 'bg-teal-100 text-teal-800 dark:bg-teal-900/30 dark:text-teal-300' : ($worker->pay_type === 'daily' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300' : ($worker->pay_type === 'weekly' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300')) }}">
                    {{ $worker->payTypeLabel() }} {{ $worker->pay_type === 'piece' && (float)$worker->rate == 0 ? '(حسب الأعمال المنفذة)' : '(' . format_money($worker->rate) . ')' }}
                </span>
                <a href="{{ route('workers.edit', $worker->id) }}" class="px-2.5 py-1 rounded-xl border theme-border text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-700 dark:text-slate-300">
                    ✏️ تعديل
                </a>
            </div>
            <p class="theme-text-muted text-sm mt-1">هاتف: {{ $worker->phone ?? '—' }} | تاريخ التعيين: {{ format_date($worker->hire_date) }}</p>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto">
            <button @click="advanceModalOpen = true" class="px-3.5 sm:px-4 h-10 sm:h-11 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span>صرف سلفة</span>
            </button>
            <button @click="installModalOpen = true" class="btn-primary px-3.5 sm:px-4 h-10 sm:h-11 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z"/></svg>
                <span>عمل / تركيب بالقطعة</span>
            </button>
            <button @click="bonusModalOpen = true" class="px-3.5 sm:px-4 h-10 sm:h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5.5A2.5 2.5 0 109.5 8H12zm-7 4h14M5 12a2 2 0 01-2-2V7a2 2 0 012-2h14a2 2 0 012 2v3a2 2 0 01-2 2M5 12v7a2 2 0 002 2h10a2 2 0 002-2v-7"/></svg>
                <span>مكافأة</span>
            </button>
            <button @click="deductionModalOpen = true" class="theme-bg-surface border border-rose-300 dark:border-rose-900/60 text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 px-3.5 sm:px-4 h-10 sm:h-11 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                <span>استقطاع</span>
            </button>
        </div>
    </div>

    <!-- Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">السلف المعلقة (المطلوبة)</span>
            <div class="mt-2 text-2xl font-black text-rose-600">
                {{ format_money($worker->advances->where('status', 'pending')->sum('amount')) }}
            </div>
            <span class="text-[11px] theme-text-muted block mt-1">تُخصم من الراتب القادم</span>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">مستحقات التركيبات المعلقة</span>
            <div class="mt-2 text-2xl font-black text-emerald-600">
                {{ format_money($worker->installationJobs->where('status', 'pending')->sum('amount')) }}
            </div>
            <span class="text-[11px] theme-text-muted block mt-1">تُضاف لمسير الراتب القادم</span>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">إجمالي المكافآت المعلقة</span>
            <div class="mt-2 text-2xl font-black text-blue-600">
                {{ format_money($worker->bonuses->whereNull('payroll_id')->sum('amount')) }}
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">إجمالي الاستقطاعات المعلقة</span>
            <div class="mt-2 text-2xl font-black text-amber-600">
                {{ format_money($worker->deductions->whereNull('payroll_id')->sum('amount')) }}
            </div>
        </div>
    </div>

    <!-- Piece-Rate Installations Table -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4">
        <h3 class="text-base font-black text-primary-var border-b theme-border pb-3">أعمال التركيب بالقطعة المسجلة للعامل</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">بند التركيب</th>
                        <th class="py-2.5 px-3">أمر الشغل</th>
                        <th class="py-2.5 px-3">قيمة أجر التركيب</th>
                        <th class="py-2.5 px-3">الحالة</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($worker->installationJobs as $job)
                        <tr>
                            <td class="py-2.5 px-3 font-mono text-xs">{{ format_date($job->date) }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $job->item_name }}</td>
                            <td class="py-2.5 px-3 text-xs">{{ $job->workOrder?->order_number ?? 'عام' }}</td>
                            <td class="py-2.5 px-3 font-black text-emerald-600">{{ format_money($job->amount) }}</td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded-lg text-xs font-bold {{ $job->status === 'included_in_payroll' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300' }}">
                                    {{ $job->status === 'included_in_payroll' ? 'تم الصرف بالمسير' : 'مستحق في الراتب القادم' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-4 text-center text-xs theme-text-muted">لا توجد أعمال تركيب بالقطعة مسجلة لهذا العامل.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Advances Table -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4">
        <h3 class="text-base font-black text-rose-600 border-b theme-border pb-3">سجل السلف المالية للعامل</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">مبلغ السلفة</th>
                        <th class="py-2.5 px-3">الصندوق</th>
                        <th class="py-2.5 px-3">الحالة</th>
                        <th class="py-2.5 px-3">الملاحظات</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($worker->advances as $adv)
                        <tr>
                            <td class="py-2.5 px-3 font-mono text-xs">{{ format_date($adv->date) }}</td>
                            <td class="py-2.5 px-3 font-black text-rose-600">{{ format_money($adv->amount) }}</td>
                            <td class="py-2.5 px-3 text-xs">{{ $adv->cashBox?->name }}</td>
                            <td class="py-2.5 px-3">
                                <span class="px-2 py-0.5 rounded-lg text-xs font-bold {{ $adv->status === 'deducted' ? 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950/40 dark:text-rose-300' }}">
                                    {{ $adv->status === 'deducted' ? 'تم الخصم بالمسير' : 'معلقة (مطلوبة)' }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 text-xs">{{ $adv->notes ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-4 text-center text-xs theme-text-muted">لا توجد سلف مسجلة للعامل.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ADVANCE MODAL -->
    <div x-show="advanceModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="advanceModalOpen = false">
            <h3 class="text-lg font-black text-rose-600">صرف سلفة مالية للعامل</h3>
            
            <form action="{{ route('workers.advance.store', $worker->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">مبلغ السلفة (ج.م) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-lg font-black text-rose-600">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">الخزينة المنصرف منها</label>
                        <select name="cash_box_id" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                            @foreach($cashBoxes as $box)
                                <option value="{{ $box->id }}">{{ $box->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">تاريخ الصرف</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات</label>
                    <input type="text" name="notes" placeholder="سلفة شخصية، لحين الراتب..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="w-full h-12 rounded-xl font-bold text-sm bg-rose-600 hover:bg-rose-700 text-white">صرف السلفة وخصمها من الخزينة</button>
                    <button type="button" @click="advanceModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- INSTALLATION / PIECEWORK MODAL -->
    <div x-show="installModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="installModalOpen = false">
            <h3 class="text-lg font-black text-primary-var">تسجيل عمل / مصنعية بالقطعة</h3>
            
            <form action="{{ route('workers.installation.store', $worker->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">بند العمل أو التركيب <span class="text-rose-500">*</span></label>
                    <input type="text" name="item_name" required placeholder="مثال: مصنعية سرير كابوتنيه، تركيب دولاب 3 ضلفة، تفصيل..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">قيمة الأجر المستحق (ج.م) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" value="{{ (float)$worker->rate > 0 ? $worker->rate : '' }}" required placeholder="0.00" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-black text-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">تاريخ التنفيذ</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">أمر الشغل المرتبط (اختياري)</label>
                    <select name="work_order_id" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                        <option value="">-- تركيب عام بدون أمر محدد --</option>
                        @foreach($orders as $o)
                            <option value="{{ $o->id }}">{{ $o->order_number }} - {{ $o->customer?->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 h-12 rounded-xl font-bold text-sm">تسجيل التركيب</button>
                    <button type="button" @click="installModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- BONUS MODAL -->
    <div x-show="bonusModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="bonusModalOpen = false">
            <h3 class="text-lg font-black text-emerald-600">تسجيل مكافأة / حافز إضافي للعامل</h3>
            
            <form action="{{ route('workers.bonus.store', $worker->id) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">مبلغ المكافأة (ج.م) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-black text-emerald-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">التاريخ</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">سبب المكافأة <span class="text-rose-500">*</span></label>
                    <input type="text" name="reason" required placeholder="إنجاز في الميعاد، جودة عالية..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 h-12 rounded-xl font-bold text-sm bg-emerald-600 hover:bg-emerald-700">حفظ المكافأة</button>
                    <button type="button" @click="bonusModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- DEDUCTION MODAL -->
    <div x-show="deductionModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="deductionModalOpen = false">
            <h3 class="text-lg font-black text-rose-600">تسجيل استقطاع / جزاء مالي</h3>
            
            <form action="{{ route('workers.deduction.store', $worker->id) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">مبلغ الجزاء (ج.م) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-black text-rose-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">التاريخ</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">سبب الاستقطاع <span class="text-rose-500">*</span></label>
                    <input type="text" name="reason" required placeholder="تلف خامة، تأخير متكرر..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="w-full h-12 rounded-xl font-bold text-sm bg-rose-600 hover:bg-rose-700 text-white">تأكيد الاستقطاع</button>
                    <button type="button" @click="deductionModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
