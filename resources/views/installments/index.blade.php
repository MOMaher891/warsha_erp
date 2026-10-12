@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ payModalOpen: false, currentInstallment: null, maxAmount: 0 }">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary-var">الأقساط ومتابعة التحصيل</h1>
            <p class="theme-text-muted text-sm">متابعة الأقساط المستحقة، المتأخرة، وإرسال تنبيهات واتساب المباشرة للعملاء</p>
        </div>
        <a href="{{ route('installments.collect') }}" class="btn-primary h-11 px-5 rounded-xl font-bold text-sm flex items-center justify-center gap-2 shadow-sm whitespace-nowrap w-full sm:w-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
            <span>تحصيل دفعة / قسط جديد</span>
        </a>
    </div>

    <!-- Quick Filter Tabs -->
    <div class="flex flex-wrap gap-2 text-sm font-bold">
        <a href="{{ route('installments.index') }}" class="px-4 py-2.5 rounded-xl transition-all {{ !request('due_filter') && !request('status') ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100' }}">
            الكل
        </a>
        <a href="{{ route('installments.index', ['due_filter' => 'overdue']) }}" class="px-4 py-2.5 rounded-xl transition-all {{ request('due_filter') === 'overdue' ? 'bg-rose-600 text-white shadow-sm' : 'theme-bg-surface text-rose-600 border theme-border hover:bg-rose-50' }}">
            ⚠️ الأقساط المتأخرة
        </a>
        <a href="{{ route('installments.index', ['due_filter' => 'today']) }}" class="px-4 py-2.5 rounded-xl transition-all {{ request('due_filter') === 'today' ? 'bg-blue-600 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100' }}">
            📅 مستحق اليوم
        </a>
        <a href="{{ route('installments.index', ['due_filter' => 'this_week']) }}" class="px-4 py-2.5 rounded-xl transition-all {{ request('due_filter') === 'this_week' ? 'bg-purple-600 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100' }}">
            📆 مستحق هذا الأسبوع
        </a>
        <a href="{{ route('installments.index', ['status' => 'paid']) }}" class="px-4 py-2.5 rounded-xl transition-all {{ request('status') === 'paid' ? 'bg-emerald-600 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100' }}">
            ✓ الأقساط المسددة
        </a>
    </div>

    <!-- Mobile Card View (Visible on small screens) -->
    <div class="block md:hidden space-y-3">
        @forelse($installments as $ins)
            <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-xs">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('orders.show', $ins->work_order_id) }}" class="font-mono font-black text-amber-600 hover:underline text-xs">
                                {{ $ins->workOrder->order_number }}
                            </a>
                            <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                قسط #{{ $ins->installment_number }}
                            </span>
                        </div>
                        <h4 class="font-bold text-base mt-1 text-slate-900 dark:text-white">
                            {{ $ins->customer->name }}
                        </h4>
                        <span class="text-xs font-mono text-slate-500">{{ $ins->customer->primaryPhone() ?? '—' }}</span>
                    </div>
                    <div class="text-left shrink-0">
                        @if($ins->status === 'paid')
                            <span class="px-2.5 py-1 rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300 text-xs font-bold">مسدد بالكامل</span>
                        @elseif($ins->status === 'partial')
                            <span class="px-2.5 py-1 rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300 text-xs font-bold">مسدد جزئياً</span>
                        @elseif($ins->isOverdue())
                            <span class="px-2.5 py-1 rounded-xl bg-rose-100 text-rose-800 dark:bg-rose-950/40 dark:text-rose-300 text-xs font-bold">متأخر!</span>
                        @else
                            <span class="px-2.5 py-1 rounded-xl bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300 text-xs font-bold">مستحق</span>
                        @endif
                        <span class="text-xs theme-text-muted block text-[10px] mt-1 text-center font-mono">
                            {{ format_date($ins->due_date) }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 text-xs py-2.5 my-2 border-y theme-border bg-slate-50/70 dark:bg-slate-800/40 rounded-xl px-3 text-center">
                    <div>
                        <span class="theme-text-muted block text-[10px]">القسط:</span>
                        <span class="font-black text-xs text-slate-800 dark:text-slate-100">{{ format_money($ins->amount) }}</span>
                    </div>
                    <div>
                        <span class="theme-text-muted block text-[10px]">المدفوع:</span>
                        <span class="font-black text-xs text-emerald-600">{{ format_money($ins->paid_amount) }}</span>
                    </div>
                    <div>
                        <span class="theme-text-muted block text-[10px]">المتبقي:</span>
                        <span class="font-black text-xs {{ $ins->remaining_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ format_money($ins->remaining_amount) }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    @if($ins->status !== 'paid')
                        <button @click="currentInstallment = {{ $ins->id }}; maxAmount = {{ $ins->remaining_amount }}; payModalOpen = true" class="btn-primary flex-1 py-2.5 rounded-xl text-xs font-bold text-center">
                            سداد القسط الآن 💵
                        </button>
                        @php
                            $waLink = app(\App\Services\InstallmentService::class)->getWhatsAppReminderLink($ins);
                        @endphp
                        @if($waLink)
                            <a href="{{ $waLink }}" target="_blank" title="إرسال تذكير واتساب" class="p-2.5 rounded-xl bg-emerald-500 text-white font-bold text-xs hover:bg-emerald-600 shrink-0">
                                📱
                            </a>
                        @endif
                    @else
                        <span class="w-full py-2 text-center text-xs text-slate-400 font-bold block bg-slate-50 dark:bg-slate-800 rounded-xl">خالص ومسدد بالكامل ✓</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="theme-bg-surface border theme-border rounded-2xl p-6 text-center theme-text-muted">
                لا توجد أقساط مسجلة في هذا القسم.
            </div>
        @endforelse

        <div class="p-3 theme-bg-surface border theme-border rounded-2xl">
            {{ $installments->links() }}
        </div>
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
        <div class="mobile-scroll-hint">
            <span>جدول الأقساط</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm min-w-[800px]">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-4 px-4">رقم الأمر</th>
                        <th class="py-4 px-4 cell-wrap">العميل</th>
                        <th class="py-4 px-4">الهاتف</th>
                        <th class="py-4 px-4">رقم القسط</th>
                        <th class="py-4 px-4">تاريخ الاستحقاق</th>
                        <th class="py-4 px-4">قيمة القسط</th>
                        <th class="py-4 px-4">المدفوع</th>
                        <th class="py-4 px-4">المتبقي</th>
                        <th class="py-4 px-4">الحالة</th>
                        <th class="py-4 px-4 text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($installments as $ins)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-mono font-bold">
                                <a href="{{ route('orders.show', $ins->work_order_id) }}" class="text-amber-600 hover:underline">
                                    {{ $ins->workOrder->order_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 font-bold cell-wrap">{{ $ins->customer->name }}</td>
                            <td class="py-3.5 px-4 font-mono text-xs">{{ $ins->customer->primaryPhone() ?? '—' }}</td>
                            <td class="py-3.5 px-4 font-bold text-xs">قسط #{{ $ins->installment_number }}</td>
                            <td class="py-3.5 px-4 font-mono text-xs">
                                {{ format_date($ins->due_date) }}
                                @if($ins->isOverdue())
                                    <span class="text-rose-600 font-black block text-[11px]">متأخر!</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-black">{{ format_money($ins->amount) }}</td>
                            <td class="py-3.5 px-4 font-bold text-emerald-600">{{ format_money($ins->paid_amount) }}</td>
                            <td class="py-3.5 px-4 font-black {{ $ins->remaining_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                {{ format_money($ins->remaining_amount) }}
                            </td>
                            <td class="py-3.5 px-4">
                                @if($ins->status === 'paid')
                                    <span class="px-2.5 py-1 rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300 text-xs font-bold">مسدد بالكامل</span>
                                @elseif($ins->status === 'partial')
                                    <span class="px-2.5 py-1 rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300 text-xs font-bold">مسدد جزئياً</span>
                                @elseif($ins->isOverdue())
                                    <span class="px-2.5 py-1 rounded-xl bg-rose-100 text-rose-800 dark:bg-rose-950/40 dark:text-rose-300 text-xs font-bold">متأخر عن السداد</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-xl bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300 text-xs font-bold">مستحق</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($ins->status !== 'paid')
                                        <button @click="currentInstallment = {{ $ins->id }}; maxAmount = {{ $ins->remaining_amount }}; payModalOpen = true" class="btn-primary px-3 py-1.5 rounded-xl text-xs font-bold">
                                            سداد 💵
                                        </button>
                                        @php
                                            $waLink = app(\App\Services\InstallmentService::class)->getWhatsAppReminderLink($ins);
                                        @endphp
                                        @if($waLink)
                                            <a href="{{ $waLink }}" target="_blank" title="إرسال تذكير واتساب" class="p-1.5 rounded-xl bg-emerald-500 text-white font-bold text-xs hover:bg-emerald-600">
                                                📱
                                            </a>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400 font-bold">خالص ✓</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-8 text-center theme-text-muted">لا توجد أقساط مسجلة في هذا القسم.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t theme-border">
            {{ $installments->links() }}
        </div>
    </div>

    <!-- PAY INSTALLMENT MODAL -->
    <div x-show="payModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="payModalOpen = false">
            <h3 class="text-lg font-black text-emerald-600">سداد قسط مستحق</h3>
            
            <form :action="'/installments/' + currentInstallment + '/pay'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-bold mb-2">المبلغ المسدد (ج.م) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" :max="maxAmount" :value="maxAmount" name="amount" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-lg font-black text-emerald-600">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">الخزينة</label>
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
                            <option value="cheque">شيك</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات</label>
                    <input type="text" name="notes" placeholder="ملاحظات السداد..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 h-12 rounded-xl font-bold text-sm bg-emerald-600 hover:bg-emerald-700">تأكيد سداد القسط</button>
                    <button type="button" @click="payModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
