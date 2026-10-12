@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ invoiceModalOpen: false, payModalOpen: false, invoiceItems: [{ item_id: '', quantity: 1, unit_cost: 0 }] }">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-primary-var">{{ $supplier->name }}</h1>
                <span class="font-mono text-xs font-bold theme-text-muted">{{ $supplier->code }}</span>
            </div>
            <p class="theme-text-muted text-sm mt-1">هاتف: {{ $supplier->phone ?? '—' }} | العنوان: {{ $supplier->address ?? '—' }}</p>
        </div>

        <div class="grid grid-cols-1 sm:flex sm:items-center gap-2 w-full sm:w-auto">
            <button @click="invoiceModalOpen = true" class="btn-primary h-10 sm:h-11 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span>فاتورة مشتريات (توريد خامات)</span>
            </button>
            <button @click="payModalOpen = true" class="px-4 h-10 sm:h-11 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm flex items-center justify-center gap-1.5 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span>سداد دفعة للمورد</span>
            </button>
        </div>
    </div>

    <!-- Balance Card -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">الرصيد الحالي للمورد</span>
            <div class="mt-2 text-2xl font-black {{ $supplier->balance > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                {{ format_money(abs($supplier->balance)) }}
                <span class="text-xs font-bold">{{ $supplier->balance >= 0 ? '(له علينا)' : '(مدين لنا)' }}</span>
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">الرصيد الافتتاحي</span>
            <div class="mt-2 text-xl font-black text-slate-700 dark:text-slate-300">
                {{ format_money($supplier->opening_balance) }}
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">عدد فواتير التوريد</span>
            <div class="mt-2 text-xl font-black text-purple-600">
                {{ $supplier->purchaseInvoices->count() }} فاتورة
            </div>
        </div>
    </div>

    <!-- Purchase Invoices Table -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4">
        <h3 class="text-base font-black text-primary-var border-b theme-border pb-3">فواتير المشتريات وتوريد الخامات</h3>
        
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-2.5 px-3">رقم الفاتورة</th>
                        <th class="py-2.5 px-3">التاريخ</th>
                        <th class="py-2.5 px-3">إجمالي القيمة</th>
                        <th class="py-2.5 px-3">المسدد</th>
                        <th class="py-2.5 px-3">المتبقي</th>
                        <th class="py-2.5 px-3">الأصناف الموردة</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($supplier->purchaseInvoices as $inv)
                        <tr>
                            <td class="py-2.5 px-3 font-mono font-bold">{{ $inv->invoice_number }}</td>
                            <td class="py-2.5 px-3 font-mono text-xs">{{ format_date($inv->invoice_date) }}</td>
                            <td class="py-2.5 px-3 font-black">{{ format_money($inv->total_amount) }}</td>
                            <td class="py-2.5 px-3 font-bold text-emerald-600">{{ format_money($inv->paid_amount) }}</td>
                            <td class="py-2.5 px-3 font-bold text-rose-600">{{ format_money($inv->remaining_amount) }}</td>
                            <td class="py-2.5 px-3 text-xs">
                                @foreach($inv->items as $item)
                                    <span class="inline-block bg-slate-100 dark:bg-slate-800 px-2 py-0.5 rounded-lg ml-1 font-semibold">
                                        {{ $item->item?->name }} ({{ format_qty($item->quantity) }})
                                    </span>
                                @endforeach
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-4 text-center text-xs theme-text-muted">لا توجد فواتير شراء مسجلة لهذا المورد بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- NEW PURCHASE INVOICE MODAL -->
    <div x-show="invoiceModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-2xl w-full p-6 space-y-4 shadow-2xl max-h-[90vh] overflow-y-auto" @click.away="invoiceModalOpen = false">
            <h3 class="text-lg font-black text-primary-var">تسجيل فاتورة شراء (توريد خامات للمخزن)</h3>
            
            <form action="{{ route('suppliers.store_invoice', $supplier->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">تاريخ الفاتورة <span class="text-rose-500">*</span></label>
                    <input type="date" name="invoice_date" value="{{ date('Y-m-d') }}" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="space-y-3">
                    <label class="block text-xs font-bold">بنود الفاتورة والخامات المشتراة:</label>
                    <template x-for="(row, rIndex) in invoiceItems" :key="rIndex">
                        <div class="grid grid-cols-12 gap-2 items-center p-3 rounded-2xl border theme-border bg-slate-50 dark:bg-slate-800/40">
                            <div class="col-span-6">
                                <select :name="'items[' + rIndex + '][item_id]'" x-model="row.item_id" required class="w-full h-10 px-2 rounded-xl border theme-border bg-white dark:bg-slate-800 text-xs font-semibold">
                                    <option value="">-- اختر الصنف --</option>
                                    @foreach($items as $itm)
                                        <option value="{{ $itm->id }}">{{ $itm->name }} ({{ $itm->unit?->name }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-span-3">
                                <input type="number" step="0.001" min="0.001" :name="'items[' + rIndex + '][quantity]'" x-model.number="row.quantity" required placeholder="الكمية" class="w-full h-10 px-2 rounded-xl border theme-border bg-white dark:bg-slate-800 text-xs font-semibold">
                            </div>
                            <div class="col-span-3">
                                <input type="number" step="0.01" min="0" :name="'items[' + rIndex + '][unit_cost]'" x-model.number="row.unit_cost" required placeholder="سعر الشراء" class="w-full h-10 px-2 rounded-xl border theme-border bg-white dark:bg-slate-800 text-xs font-semibold">
                            </div>
                        </div>
                    </template>
                    <button type="button" @click="invoiceItems.push({ item_id: '', quantity: 1, unit_cost: 0 })" class="text-xs font-bold text-amber-600 hover:underline">
                        + إضافة بند إضافي للفاتورة
                    </button>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات الفاتورة</label>
                    <input type="text" name="notes" placeholder="رقم إذن التوريد أو ملاحظات..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 h-12 rounded-xl font-bold text-sm">حفظ الفاتورة وإضافة الكميات للمخزن</button>
                    <button type="button" @click="invoiceModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- SUPPLIER PAYMENT MODAL -->
    <div x-show="payModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="payModalOpen = false">
            <h3 class="text-lg font-black text-emerald-600">سداد دفعة للمورد</h3>
            
            <form action="{{ route('suppliers.record_payment', $supplier->id) }}" method="POST" class="space-y-4">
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
                            <option value="cheque">شيك</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات السداد</label>
                    <input type="text" name="notes" placeholder="دفعة تحت الحساب، تسوية فاتورة..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="w-full h-12 rounded-xl font-bold text-sm bg-emerald-600 hover:bg-emerald-700 text-white">تأكيد سداد المبلغ للمورد</button>
                    <button type="button" @click="payModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
