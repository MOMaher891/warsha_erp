@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="workshopApp()">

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
    <div x-show="jobModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-3 sm:p-6" style="display: none;" @click.self="jobModalOpen = false">
        <div class="min-h-full flex items-center justify-center py-4 sm:py-6" @click.self="jobModalOpen = false">
            <div class="theme-bg-surface border theme-border rounded-3xl max-w-2xl w-full p-4 sm:p-7 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between border-b theme-border pb-3">
                    <div>
                        <h3 class="text-base sm:text-lg font-black text-primary-var">إسناد خدمة / مهمة للورشة الخارجية</h3>
                        <p class="text-[11px] sm:text-xs theme-text-muted mt-0.5">تحديد بنود أمر الشغل وأجر كل قطعة لحساب الإجمالي تلقائياً</p>
                    </div>
                    <button type="button" @click="jobModalOpen = false" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 text-base font-bold transition-colors">✕</button>
                </div>
            
            <form action="{{ route('workshops.store_job', $workshop->id) }}" method="POST" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1.5">ربط بأمر شغل عميل (اختياري)</label>
                        <select name="work_order_id" x-model="selectedOrderId" @change="onOrderChange()" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                            <option value="">-- خدمة عامة للورشة --</option>
                            @foreach($orders as $o)
                                <option value="{{ $o->id }}">{{ $o->order_number }} - {{ $o->customer?->name ?? 'عميل نقدي' }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold mb-1.5">تاريخ تسجيل المهمة</label>
                        <input type="date" name="date" x-model="jobDate" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    </div>
                </div>

                <!-- ITEMS BREAKDOWN TABLE (Calculates Cost * Qty) -->
                <div class="border theme-border rounded-2xl p-3 sm:p-4 bg-slate-50/50 dark:bg-slate-800/30 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <span class="text-xs font-black text-slate-800 dark:text-slate-200">تفاصيل بنود ومصنعية الورشة</span>
                            <span class="text-[11px] theme-text-muted block">حدد أجر القطعة وسيقوم النظام بالحساب تلقائياً</span>
                        </div>
                        <button type="button" @click="addItem()" class="shrink-0 px-3 py-1.5 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 hover:bg-amber-500/20 text-xs font-bold transition-colors flex items-center gap-1">
                            <span>+</span>
                            <span>إضافة بند</span>
                        </button>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(item, idx) in jobItems" :key="idx">
                            <div class="bg-white dark:bg-slate-800 p-3 sm:p-3.5 rounded-2xl border theme-border shadow-xs space-y-2.5 transition-all">
                                <!-- Card Header: Index and Remove Button -->
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-5 h-5 rounded-md bg-amber-500/15 text-amber-600 dark:text-amber-400 text-[11px] font-black flex items-center justify-center font-mono" x-text="idx + 1"></span>
                                        <span class="text-[11px] font-bold text-slate-700 dark:text-slate-300">اسم الصنف أو البند</span>
                                    </div>
                                    <button type="button" @click="removeItem(idx)" x-show="jobItems.length > 1" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-400 px-2 py-0.5 rounded-lg hover:bg-rose-50 dark:hover:bg-rose-950/40 text-[11px] font-bold transition-colors flex items-center gap-1" title="حذف">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                        <span>حذف</span>
                                    </button>
                                </div>

                                <!-- Item Name Input -->
                                <div>
                                    <input type="text" x-model="item.item_name" @input="updateTotals()" required placeholder="مثال: شباك، باب، دولاب، كرسي..." class="w-full h-10 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-700/50 text-xs font-semibold focus:ring-2 focus:ring-amber-500/20">
                                </div>

                                <!-- Quantity, Unit Cost, and Line Total in Responsive Grid -->
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 pt-0.5">
                                    <div>
                                        <label class="block text-[10px] font-bold theme-text-muted mb-1 text-center sm:text-right">العدد / الكمية</label>
                                        <input type="number" step="0.01" min="0.01" x-model.number="item.quantity" @input="updateTotals()" required class="w-full h-9 px-2 rounded-xl border theme-border bg-slate-50 dark:bg-slate-700/50 text-xs font-bold text-center">
                                    </div>

                                    <div>
                                        <label class="block text-[10px] font-bold theme-text-muted mb-1 text-center sm:text-right">أجر القطعة (ج.م)</label>
                                        <input type="number" step="0.01" min="0" x-model.number="item.unit_cost" @input="updateTotals()" required placeholder="0.00" class="w-full h-9 px-2 rounded-xl border theme-border bg-slate-50 dark:bg-slate-700/50 text-xs font-bold text-center text-slate-900 dark:text-white font-mono">
                                    </div>

                                    <div class="col-span-2 sm:col-span-1 flex items-center justify-between sm:flex-col sm:justify-center px-3 py-2 sm:py-1 rounded-xl bg-slate-100 dark:bg-slate-900/60 border theme-border">
                                        <span class="text-[10px] font-bold text-slate-600 dark:text-slate-400">إجمالي البند:</span>
                                        <span class="text-xs font-black text-slate-900 dark:text-white font-mono" x-text="((item.quantity || 0) * (item.unit_cost || 0)).toFixed(2) + ' ج.م'"></span>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- TOTAL DISPLAY BOX -->
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-slate-900 text-white dark:bg-slate-950 border border-slate-700/80 shadow-md flex items-center justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                <span class="text-xs sm:text-sm font-black text-white">إجمالي مصنعية الورشة:</span>
                            </div>
                            <span class="text-[10px] sm:text-[11px] text-slate-300 dark:text-slate-400 block mt-0.5">مجموع (العدد × أجر القطعة) لكافة البنود</span>
                        </div>
                        <div class="text-left shrink-0 font-mono">
                            <span class="text-xl sm:text-2xl font-black text-amber-400" x-text="costAmount.toFixed(2)"></span>
                            <span class="text-xs sm:text-sm font-bold text-slate-300 mr-1">ج.م</span>
                        </div>
                    </div>
                </div>

                <!-- Hidden cost_amount that receives calculated sum -->
                <input type="hidden" name="cost_amount" :value="costAmount">

                <div>
                    <label class="block text-xs font-bold mb-1">بيان وتفاصيل الخدمة المسجلة <span class="text-rose-500">*</span></label>
                    <input type="text" name="service_description" x-model="serviceDescription" required placeholder="مثال: دهان لاكيه 4 أبواب، تصنيع شباكين..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                    <span class="text-[11px] theme-text-muted mt-0.5 block">يتم تعبئته تلقائياً من البنود أعلاه، ويمكنك تعديله يدوياً إذا رغبت.</span>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات تشغيلية</label>
                    <input type="text" name="notes" x-model="jobNotes" placeholder="تعليمات خاصة، شروط التسليم، مواصفات..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex flex-col-reverse sm:flex-row gap-2 pt-2">
                    <button type="button" @click="jobModalOpen = false" class="h-11 sm:h-12 px-5 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                    <button type="submit" :disabled="costAmount <= 0" class="btn-primary flex-1 h-11 sm:h-12 rounded-xl font-bold text-xs sm:text-sm disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-1">
                        <span>تسجيل المهمة وإثبات الاستحقاق (</span>
                        <span x-text="costAmount.toFixed(2) + ' ج.م'"></span>
                        <span>)</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    <!-- WORKSHOP PAYMENT MODAL -->
    <div x-show="payModalOpen" class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs p-3 sm:p-6" style="display: none;" @click.self="payModalOpen = false">
        <div class="min-h-full flex items-center justify-center py-4" @click.self="payModalOpen = false">
            <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-5 sm:p-6 space-y-4 shadow-2xl my-auto">
                <div class="flex items-center justify-between border-b theme-border pb-3">
                    <h3 class="text-base sm:text-lg font-black text-emerald-600">سداد مستحقات للورشة الخارجية</h3>
                    <button type="button" @click="payModalOpen = false" class="w-8 h-8 rounded-full flex items-center justify-center text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 text-base font-bold transition-colors">✕</button>
                </div>
                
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

                    <div class="flex flex-col-reverse sm:flex-row gap-2 pt-2">
                        <button type="button" @click="payModalOpen = false" class="h-11 sm:h-12 px-5 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                        <button type="submit" class="flex-1 h-11 sm:h-12 rounded-xl font-bold text-sm bg-emerald-600 hover:bg-emerald-700 text-white">تأكيد سداد المبلغ للورشة</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

<script>
    function workshopApp() {
        return {
            jobModalOpen: false,
            payModalOpen: false,
            orders: @json($ordersJson ?? []),
            selectedOrderId: '',
            serviceDescription: '',
            costAmount: 0,
            jobDate: '{{ date('Y-m-d') }}',
            jobNotes: '',
            jobItems: [
                { item_name: '', quantity: 1, unit_cost: 0 }
            ],
            onOrderChange() {
                if (!this.selectedOrderId) {
                    return;
                }
                const order = this.orders.find(o => String(o.id) === String(this.selectedOrderId));
                if (order && order.items && order.items.length > 0) {
                    this.jobItems = order.items.map(it => ({
                        item_name: it.item_name,
                        quantity: parseFloat(it.quantity) || 1,
                        unit_cost: 0
                    }));
                } else {
                    this.jobItems = [{ item_name: '', quantity: 1, unit_cost: 0 }];
                }
                this.updateTotals();
            },
            addItem() {
                this.jobItems.push({ item_name: '', quantity: 1, unit_cost: 0 });
                this.updateTotals();
            },
            removeItem(index) {
                if (this.jobItems.length > 1) {
                    this.jobItems.splice(index, 1);
                    this.updateTotals();
                }
            },
            updateTotals() {
                let total = 0;
                const parts = [];
                this.jobItems.forEach(it => {
                    const qty = parseFloat(it.quantity) || 0;
                    const cost = parseFloat(it.unit_cost) || 0;
                    total += (qty * cost);
                    if (it.item_name && it.item_name.trim()) {
                        parts.push(`${it.item_name} (عدد ${qty} × ${cost} ج.م)`);
                    }
                });
                this.costAmount = total > 0 ? parseFloat(total.toFixed(2)) : 0;
                this.serviceDescription = parts.length > 0 ? parts.join(' + ') : '';
            }
        };
    }
</script>
</div>
@endsection
