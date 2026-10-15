@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ statusModalOpen: false, paymentModalOpen: false }">

    <!-- Top Action Bar -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-primary-var">أمر شغل: {{ $order->order_number }}</h1>
                <span class="px-3 py-1 rounded-xl text-xs font-bold {{ $order->statusBadgeClass() }}">
                    {{ $order->statusLabel() }}
                </span>
                <span class="text-xs px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold theme-text-muted">
                    {{ $order->typeLabel() }}
                </span>
            </div>
            <p class="theme-text-muted text-sm mt-1">تاريخ الطلب: {{ format_date($order->order_date) }} | موعد التسليم: {{ format_date($order->expected_delivery_date) }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Change Status Button -->
            <button @click="statusModalOpen = true" class="btn-primary h-10 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.03 8.03 0 01-15.357-2m15.357 2H15"/></svg>
                <span>تغيير حالة الطلب</span>
            </button>

            <!-- Collect Payment Button -->
            @if($order->remaining_amount > 0)
                <button @click="paymentModalOpen = true" class="h-10 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>تحصيل دفعة</span>
                </button>
            @endif

            <!-- Print A4 -->
            <a href="{{ route('orders.print_a4', $order->id) }}" target="_blank" class="h-10 px-3.5 rounded-xl border theme-border font-bold text-xs sm:text-sm hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center gap-1.5 whitespace-nowrap theme-bg-surface text-slate-700 dark:text-slate-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4H7v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                <span>طباعة A4</span>
            </a>

            <!-- Print 80mm Thermal -->
            <a href="{{ route('orders.print_thermal', $order->id) }}" target="_blank" class="h-10 px-3.5 rounded-xl border theme-border font-bold text-xs sm:text-sm hover:bg-slate-100 dark:hover:bg-slate-800 flex items-center justify-center gap-1.5 whitespace-nowrap theme-bg-surface text-slate-700 dark:text-slate-200">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>بون حراري</span>
            </a>

            <!-- WhatsApp Share -->
            @if($order->customer?->whatsappPhone())
                <a href="https://api.whatsapp.com/send?phone={{ preg_replace('/[^0-9]/', '', $order->customer->whatsappPhone()) }}&text={{ urlencode('مرحباً بك! تفاصيل أمر الشغل ' . $order->order_number . ' بمبلغ ' . format_money($order->final_amount) . '، المدفوع: ' . format_money($order->paid_amount) . '، المتبقي: ' . format_money($order->remaining_amount)) }}" target="_blank" class="h-10 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 whitespace-nowrap shadow-xs">
                    <span>واتساب</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Financial Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">القيمة الصافية للطلب</span>
            <div class="mt-2 text-2xl font-black text-slate-800 dark:text-slate-100">
                {{ format_money($order->final_amount) }}
            </div>
            @if($order->discount_amount > 0)
                <span class="text-[11px] text-rose-500 font-bold block mt-1">شامل خصم: {{ format_money($order->discount_amount) }}</span>
            @endif
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">المبلغ المحصل (المدفوع)</span>
            <div class="mt-2 text-2xl font-black text-emerald-600">
                {{ format_money($order->paid_amount) }}
            </div>
            <span class="text-[11px] theme-text-muted block mt-1">عربون ودفعات مسددة</span>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">المبلغ المتبقي</span>
            <div class="mt-2 text-2xl font-black {{ $order->remaining_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                {{ format_money($order->remaining_amount) }}
            </div>
            <span class="text-[11px] font-bold block mt-1 {{ $order->remaining_amount > 0 ? 'text-rose-500' : 'text-emerald-500' }}">
                {{ $order->remaining_amount > 0 ? 'مستحق عند التسليم' : 'تم السداد بالكامل' }}
            </span>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">حالة الخامات بالمخزن</span>
            <div class="mt-2 text-lg font-bold {{ $order->stock_deducted ? 'text-purple-600' : 'text-amber-600' }}">
                {{ $order->stock_deducted ? '✓ تم خصم المواد' : 'لم تُخصم بعد (قيد الانتظار)' }}
            </div>
            <span class="text-[11px] theme-text-muted block mt-1">تخصم آلياً عند بدء التنفيذ</span>
        </div>
    </div>

    <!-- Customer & Order Meta -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6">
        <h3 class="text-base font-black text-amber-600 border-b theme-border pb-3 mb-4">بيانات العميل والتسليم</h3>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-sm">
            <div>
                <span class="font-bold text-xs theme-text-muted block">اسم العميل:</span>
                <span class="font-black text-base">{{ $order->customer?->name ?? 'عميل نقدي' }}</span>
                @if($order->customer)
                    <a href="{{ route('customers.show', $order->customer->id) }}" class="text-xs text-amber-600 font-bold block hover:underline">عرض ملف العميل ←</a>
                @endif
            </div>
            <div>
                <span class="font-bold text-xs theme-text-muted block">رقم الهاتف:</span>
                <span class="font-mono">{{ $order->customer?->primaryPhone() ?? '—' }}</span>
            </div>
            <div>
                <span class="font-bold text-xs theme-text-muted block">عنوان التسليم:</span>
                <span>{{ $order->customer?->address ?? 'استلام من المعرض' }}</span>
            </div>
        </div>
        @if($order->notes)
            <div class="mt-4 p-3 rounded-2xl bg-slate-50 dark:bg-slate-800/40 text-xs font-semibold">
                <strong>ملاحظات:</strong> {{ $order->notes }}
            </div>
        @endif
    </div>

    <!-- Items Table -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6">
        <h3 class="text-base font-black text-amber-600 border-b theme-border pb-3 mb-4">بنود أمر الشغل</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="border-b theme-border text-xs font-black theme-text-muted">
                        <th class="py-2.5 px-3">#</th>
                        <th class="py-2.5 px-3">بيان الصنف والمواصفات</th>
                        <th class="py-2.5 px-3">الكمية</th>
                        <th class="py-2.5 px-3">سعر الوحدة</th>
                        <th class="py-2.5 px-3">الإجمالي</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @foreach($order->items as $idx => $item)
                        <tr>
                            <td class="py-2.5 px-3">{{ $idx + 1 }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $item->item_name }}</td>
                            <td class="py-2.5 px-3 font-semibold">{{ format_qty($item->quantity) }}</td>
                            <td class="py-2.5 px-3 font-mono">{{ format_money($item->unit_price) }}</td>
                            <td class="py-2.5 px-3 font-black text-emerald-600">{{ format_money($item->total_price) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Materials Table -->
    @if(count($order->materials) > 0)
        <div class="theme-bg-surface border theme-border rounded-3xl p-6">
            <h3 class="text-base font-black text-purple-600 border-b theme-border pb-3 mb-4">الخامات والمواد المستخدمة</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="border-b theme-border text-xs font-black theme-text-muted">
                            <th class="py-2.5 px-3">الخامة</th>
                            <th class="py-2.5 px-3">المصدر</th>
                            <th class="py-2.5 px-3">الكمية</th>
                            <th class="py-2.5 px-3">التكلفة التقديرية</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y theme-border">
                        @foreach($order->materials as $mat)
                            <tr>
                                <td class="py-2.5 px-3 font-bold">{{ $mat->material_name }}</td>
                                <td class="py-2.5 px-3">
                                    <span class="text-xs font-bold px-2 py-0.5 rounded-lg {{ $mat->source === 'custody' ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                        {{ $mat->source === 'custody' ? 'أمانة خشب شركة' : 'مخزن الورشة' }}
                                    </span>
                                </td>
                                <td class="py-2.5 px-3">{{ format_qty($mat->quantity) }}</td>
                                <td class="py-2.5 px-3 font-mono font-bold">{{ format_money($mat->total_cost) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Payments Made Table -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6">
        <div class="flex items-center justify-between border-b theme-border pb-3 mb-4">
            <h3 class="text-base font-black text-emerald-600">سجل الدفعات والمتحصلات المسددة</h3>
            @if($order->remaining_amount > 0)
                <button @click="paymentModalOpen = true" class="btn-primary px-3 py-1.5 rounded-xl text-xs font-bold">
                    + تسجيل دفعة الآن
                </button>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="border-b theme-border text-xs font-black theme-text-muted">
                        <th class="py-2.5 px-3">رقم الإيصال</th>
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">نوع الدفعة</th>
                        <th class="py-2.5 px-3">طريقة السداد</th>
                        <th class="py-2.5 px-3">الخزينة المستلمة</th>
                        <th class="py-2.5 px-3">المبلغ المحصل</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($order->payments as $p)
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold">{{ $p->payment_number }}</td>
                            <td class="py-2.5 px-3 font-mono text-xs">{{ format_date($p->payment_date) }}</td>
                            <td class="py-2.5 px-3 font-bold">{{ $p->typeLabel() }}</td>
                            <td class="py-2.5 px-3">{{ $p->methodLabel() }}</td>
                            <td class="py-2.5 px-3">{{ $p->cashBox?->name }}</td>
                            <td class="py-2.5 px-3 font-black text-emerald-600">{{ format_money($p->amount) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-xs theme-text-muted">لم يتم سداد أي دفعات لهذا الأمر بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Status History Timeline -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6">
        <h3 class="text-base font-black text-slate-700 dark:text-slate-200 border-b theme-border pb-3 mb-4">سجل تتبع الحالات (Timeline)</h3>
        <div class="space-y-3">
            @foreach($order->statusHistories as $sh)
                <div class="flex items-start gap-3 text-xs">
                    <span class="w-2 h-2 rounded-full bg-amber-500 mt-1.5 shrink-0"></span>
                    <div>
                        <span class="font-bold text-sm">{{ $sh->to_status }}</span>
                        <span class="theme-text-muted">بواسطة: {{ $sh->user?->name ?? 'النظام' }} — {{ $sh->created_at->format('Y-m-d H:i') }}</span>
                        @if($sh->notes)<p class="text-slate-500 mt-0.5">{{ $sh->notes }}</p>@endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- STATUS CHANGE MODAL -->
    <div x-show="statusModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl" @click.away="statusModalOpen = false">
            <h3 class="text-lg font-black text-primary-var">تحديث حالة أمر الشغل</h3>
            
            <form action="{{ route('orders.update_status', $order->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-bold mb-2">الحالة الجديدة</label>
                    <select name="status" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        <option value="new" {{ $order->status === 'new' ? 'selected' : '' }}>جديد</option>
                        <option value="in_progress" {{ $order->status === 'in_progress' ? 'selected' : '' }}>قيد التنفيذ (خصم الخامات من المخزن)</option>
                        <option value="ready" {{ $order->status === 'ready' ? 'selected' : '' }}>جاهز للتسليم</option>
                        <option value="delivered" {{ $order->status === 'delivered' ? 'selected' : '' }}>تم التسليم للعميل</option>
                        <option value="cancelled" {{ $order->status === 'cancelled' ? 'selected' : '' }}>ملغي (إرجاع المواد للمخزن)</option>
                    </select>
                </div>

                @if($order->remaining_amount > 0)
                    <div class="p-3.5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 text-xs space-y-2">
                        <span class="font-bold text-amber-800 dark:text-amber-200">تنبيه مالي:</span>
                        <p class="text-amber-700 dark:text-amber-300">يوجد متبقي غير مسدد على الأمر ({{ format_money($order->remaining_amount) }}).</p>
                        <label class="flex items-center gap-2 cursor-pointer font-bold text-amber-900 dark:text-amber-100">
                            <input type="checkbox" name="allow_unpaid_override" value="1" class="w-4 h-4 rounded text-amber-600">
                            <span>موافقة المالك على التسليم بالآجل (تجاوز شرط السداد التام)</span>
                        </label>
                    </div>
                @endif

                <div>
                    <label class="block text-sm font-bold mb-2">ملاحظات تغيير الحالة</label>
                    <input type="text" name="notes" placeholder="سبب التغيير أو توجيهات الورشة..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 h-12 rounded-xl font-bold text-sm">حفظ وتطبيق الحالة</button>
                    <button type="button" @click="statusModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- COLLECT PAYMENT MODAL -->
    <div x-show="paymentModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl" @click.away="paymentModalOpen = false">
            <h3 class="text-lg font-black text-emerald-600">تحصيل دفعة / عربون لأمر الشغل</h3>
            
            <form action="{{ route('installments.record_payment') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="work_order_id" value="{{ $order->id }}">
                <input type="hidden" name="customer_id" value="{{ $order->customer_id }}">

                <div>
                    <label class="block text-sm font-bold mb-2">المبلغ المحصل (ج.م) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" min="0.01" max="{{ $order->remaining_amount }}" name="amount" value="{{ $order->remaining_amount }}" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-base font-black text-emerald-600">
                    <span class="text-xs theme-text-muted mt-1 block">المتبقي المطلوب: {{ format_money($order->remaining_amount) }}</span>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-bold mb-2">الخزينة / الصندوق</label>
                        <select name="cash_box_id" required class="w-full h-12 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                            @foreach($cashBoxes as $box)
                                <option value="{{ $box->id }}">{{ $box->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold mb-2">طريقة الدفع</label>
                        <select name="payment_method" required class="w-full h-12 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                            <option value="cash">نقدي (كاش)</option>
                            <option value="bank_transfer">تحويل بنكي</option>
                            <option value="wallet">محفظة / إنستاباي</option>
                            <option value="cheque">شيك</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">ملاحظات التحصيل</label>
                    <input type="text" name="notes" placeholder="عربون حجز، دفعة عند التقطيع..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="w-full btn-primary h-12 rounded-xl font-bold text-sm bg-emerald-600 hover:bg-emerald-700">تأكيد الاستلام وطباعة الإيصال</button>
                    <button type="button" @click="paymentModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
