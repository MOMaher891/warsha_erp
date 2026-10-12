@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ jobModalOpen: false, payModalOpen: false }">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-primary-var">{{ $workshop->name }}</h1>
                <span class="font-mono text-xs font-bold theme-text-muted">{{ $workshop->code }}</span>
                <span class="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold">
                    {{ $workshop->specialty ?? 'ورشة عامة' }}
                </span>
            </div>
            <p class="theme-text-muted text-sm mt-1">هاتف: {{ $workshop->phone ?? '—' }} | العنوان: {{ $workshop->address ?? '—' }}</p>
        </div>

        <div class="grid grid-cols-1 sm:flex sm:items-center gap-2 w-full sm:w-auto">
            <button @click="jobModalOpen = true" class="btn-primary h-10 sm:h-11 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>إسناد مهمة للورشة</span>
            </button>
            <button @click="payModalOpen = true" class="px-4 h-10 sm:h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>سداد مستحقات</span>
            </button>
        </div>
    </div>

    <!-- Balance Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">الرصيد المستحق للورشة</span>
            <div class="mt-2 text-2xl font-black {{ $workshop->balance > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                {{ format_money(abs($workshop->balance)) }}
                <span class="text-xs font-bold">{{ $workshop->balance >= 0 ? '(له علينا)' : '(مدين لنا)' }}</span>
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">الرصيد الافتتاحي</span>
            <div class="mt-2 text-xl font-black text-slate-700 dark:text-slate-300">
                {{ format_money($workshop->opening_balance) }}
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">عدد المهام المنفذة</span>
            <div class="mt-2 text-xl font-black text-purple-600">
                {{ $workshop->subcontractJobs->count() }} مهمة
            </div>
        </div>
    </div>

    <!-- Subcontract Jobs Table -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4">
        <h3 class="text-base font-black text-primary-var border-b theme-border pb-3">المهام وخدمات مقاولات الباطن المنفذة</h3>
        
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-2.5 px-3">رقم المهمة</th>
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">بيان وتفاصيل الخدمة</th>
                        <th class="py-2.5 px-3">مرتبط بأمر شغل</th>
                        <th class="py-2.5 px-3">تكلفة الخدمة (استحقاق)</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($workshop->subcontractJobs as $job)
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold">{{ $job->job_number }}</td>
                            <td class="py-2.5 px-3 font-mono text-xs">{{ format_date($job->date) }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $job->service_description }}</td>
                            <td class="py-2.5 px-3">
                                @if($job->workOrder)
                                    <a href="{{ route('orders.show', $job->work_order_id) }}" class="text-amber-600 font-bold hover:underline text-xs">
                                        {{ $job->workOrder->order_number }}
                                    </a>
                                @else
                                    <span class="text-slate-400 text-xs">عام</span>
                                @endif
                            </td>
                            <td class="py-2.5 px-3 font-black text-rose-600">{{ format_money($job->cost_amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-4 text-center text-xs theme-text-muted">لا توجد مهام مسندة لهذه الورشة بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- ASSIGN JOB MODAL -->
    <div x-show="jobModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="jobModalOpen = false">
            <h3 class="text-lg font-black text-primary-var">إسناد خدمة / مهمة للورشة الخارجية</h3>
            
            <form action="{{ route('workshops.store_job', $workshop->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">بيان الخدمة المنفذة <span class="text-rose-500">*</span></label>
                    <input type="text" name="service_description" required placeholder="مثال: دهان لاكيه 4 أبواب، خرط 8 رجول سرير..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">أجر الخدمة (ج.م) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="cost_amount" required placeholder="0.00" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-black text-rose-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">التاريخ</label>
                        <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ربط بأمر شغل عميل (اختياري)</label>
                    <select name="work_order_id" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                        <option value="">-- خدمة عامة للورشة --</option>
                        @foreach($orders as $o)
                            <option value="{{ $o->id }}">{{ $o->order_number }} - {{ $o->customer?->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات</label>
                    <input type="text" name="notes" placeholder="ملاحظات تشغيلية..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 h-12 rounded-xl font-bold text-sm">تسجيل المهمة وإثبات الاستحقاق</button>
                    <button type="button" @click="jobModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- WORKSHOP PAYMENT MODAL -->
    <div x-show="payModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="payModalOpen = false">
            <h3 class="text-lg font-black text-emerald-600">سداد مستحقات للورشة الخارجية</h3>
            
            <form action="{{ route('workshops.record_payment', $workshop->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">المبلغ المسدد (ج.م) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" name="amount" required placeholder="0.00" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-base font-black text-emerald-600">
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
                        <label class="block text-xs font-bold mb-1">طريقة السداد</label>
                        <select name="payment_method" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                            <option value="cash">نقدي (كاش)</option>
                            <option value="bank_transfer">تحويل بنكي</option>
                            <option value="wallet">محفظة / إنستاباي</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات السداد</label>
                    <input type="text" name="notes" placeholder="دفعة تحت الحساب، تسوية أجور دهانات..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="w-full h-12 rounded-xl font-bold text-sm bg-emerald-600 hover:bg-emerald-700 text-white">تأكيد سداد المبلغ للورشة</button>
                    <button type="button" @click="payModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
