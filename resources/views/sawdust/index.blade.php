@extends('layouts.app')

@section('header', 'إدارة مبيعات النشارة (عوادم الخشب)')

@section('content')
<div class="space-y-6">

    <!-- Header Banner -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black flex items-center gap-2">
                <span>🪵</span>
                <span>إدارة مبيعات النشارة (عوادم ومخلفات الخشب)</span>
            </h1>
            <p class="theme-text-muted text-sm mt-1">تسجيل مبيعات النشارة كإيراد فوري للخزينة أو مبيعات آجلة ومتابعة حسابات المشترين</p>
        </div>
    </div>

    <!-- Alert Messages -->
    @if(session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-sm font-bold flex items-center gap-2">
            <span>✓</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300 text-sm font-bold">
            <p class="font-extrabold mb-1">يرجى تصحيح الأخطاء التالية:</p>
            <ul class="list-disc list-inside space-y-1 text-xs">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Main Grid: Form + Stats & Table -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- Form: Add Sawdust Sale -->
        <div class="lg:col-span-1 theme-bg-surface border theme-border rounded-3xl p-6 shadow-sm space-y-5"
             x-data="{ 
                 qty: 1, 
                 price: 50, 
                 isPaid: '1', 
                 newBuyer: false 
             }">
            <div class="border-b theme-border pb-3 flex items-center justify-between">
                <h2 class="text-lg font-black text-amber-600 flex items-center gap-2">
                    <span>➕</span>
                    <span>تسجيل بيعة نشارة جديدة</span>
                </h2>
                <span class="text-xs theme-text-muted font-bold">بيع مباشر</span>
            </div>

            <form action="{{ route('sawdust.store') }}" method="POST" class="space-y-4">
                @csrf

                <!-- Buyer Selection & New Buyer Toggle -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="block text-sm font-bold">المشتري <span class="text-rose-500">*</span></label>
                        <button type="button" 
                                @click="newBuyer = !newBuyer" 
                                class="text-xs font-bold text-amber-600 hover:text-amber-700 transition-colors cursor-pointer">
                            <span x-text="newBuyer ? '← اختيار من القائمة' : '+ مشتري جديد'"></span>
                        </button>
                    </div>

                    <div x-show="!newBuyer">
                        <select name="sawdust_buyer_id" 
                                :disabled="newBuyer"
                                class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="">مشتري نقدي عام (افتراضي)</option>
                            @foreach($buyers as $buyer)
                                <option value="{{ $buyer->id }}" {{ old('sawdust_buyer_id') == $buyer->id ? 'selected' : '' }}>
                                    {{ $buyer->name }} {{ $buyer->phone ? '(' . $buyer->phone . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="newBuyer" style="display: none;">
                        <input type="text" 
                               name="buyer_name" 
                               :disabled="!newBuyer"
                               placeholder="اكتب اسم المشتري الجديد..." 
                               value="{{ old('buyer_name') }}"
                               class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                </div>

                <!-- Sale Date -->
                <div>
                    <label class="block text-sm font-bold mb-1.5">تاريخ البيع <span class="text-rose-500">*</span></label>
                    <input type="date" 
                           name="date" 
                           value="{{ old('date', date('Y-m-d')) }}" 
                           required 
                           class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <!-- Quantity & Unit -->
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-bold mb-1.5">الكمية <span class="text-rose-500">*</span></label>
                        <input type="number" 
                               step="any" 
                               min="0.01"
                               name="quantity" 
                               x-model.number="qty" 
                               required 
                               class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-sm font-bold mb-1.5">الوحدة</label>
                        <select name="unit" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                            <option value="bag" {{ old('unit') === 'bag' ? 'selected' : '' }}>شيكارة / جوال</option>
                            <option value="ton" {{ old('unit') === 'ton' ? 'selected' : '' }}>طن</option>
                        </select>
                    </div>
                </div>

                <!-- Unit Price -->
                <div>
                    <label class="block text-sm font-bold mb-1.5">سعر الوحدة (ج.م) <span class="text-rose-500">*</span></label>
                    <input type="number" 
                           step="any" 
                           min="0.01"
                           name="unit_price" 
                           x-model.number="price" 
                           required 
                           class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <!-- Computed Total Box -->
                <div class="p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/20 flex items-center justify-between font-bold">
                    <span class="text-sm theme-text-muted">الإجمالي المحتسب:</span>
                    <span class="text-amber-600 dark:text-amber-400 font-mono text-lg font-black" x-text="(qty * price).toFixed(2) + ' ج.م'"></span>
                </div>

                <!-- Payment Method -->
                <div>
                    <label class="block text-sm font-bold mb-1.5">طريقة الدفع</label>
                    <select name="is_paid" 
                            x-model="isPaid" 
                            class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="1">مدفوع نقداً بالكامل (إيراد خزانة)</option>
                        <option value="0">آجل (يُضاف لمديونية المشتري)</option>
                    </select>
                </div>

                <!-- Cash Box (Only when Cash) -->
                <div x-show="isPaid === '1' || isPaid === 1">
                    <label class="block text-sm font-bold mb-1.5">الخزينة المستلمة</label>
                    <select name="cash_box_id" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                        @foreach($cashBoxes as $box)
                            <option value="{{ $box->id }}" {{ old('cash_box_id') == $box->id ? 'selected' : '' }}>
                                {{ $box->name }} (رصيدها: {{ format_money($box->balance) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Notes -->
                <div>
                    <label class="block text-sm font-bold mb-1.5">ملاحظات (اختياري)</label>
                    <input type="text" 
                           name="notes" 
                           value="{{ old('notes') }}"
                           placeholder="مثال: نشارة زان ناعمة..." 
                           class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <!-- Submit Button -->
                <button type="submit" class="btn-primary w-full h-12 rounded-xl font-black text-sm shadow-md flex items-center justify-center gap-2 cursor-pointer">
                    <span>حفظ وتسجيل البيعة</span>
                    <span class="text-base">💾</span>
                </button>
            </form>
        </div>

        <!-- Sales Overview & Recent Records -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- Quick Stats Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-sm">
                    <div class="text-xs font-bold theme-text-muted">إجمالي مبيعات النشارة</div>
                    <div class="text-xl font-black text-amber-600 mt-1">{{ format_money($totalSales) }}</div>
                </div>
                <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-sm">
                    <div class="text-xs font-bold theme-text-muted">مبيعات مدفوعة (كاش)</div>
                    <div class="text-xl font-black text-emerald-600 mt-1">{{ format_money($totalCollected) }}</div>
                </div>
                <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-sm">
                    <div class="text-xs font-bold theme-text-muted">مبيعات آجلة (معلقة)</div>
                    <div class="text-xl font-black text-rose-600 mt-1">{{ format_money(max(0, $totalSales - $totalCollected)) }}</div>
                </div>
            </div>

            <!-- Recent Sales Table -->
            <div class="theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
                <div class="p-4 sm:p-5 border-b theme-border flex items-center justify-between">
                    <h3 class="font-black text-base text-primary-var flex items-center gap-2">
                        <span>📜</span>
                        <span>سجل بيع النشارة الأخير</span>
                    </h3>
                    <span class="text-xs theme-text-muted font-bold">{{ $sales->total() }} بيعة مسجلة</span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-right text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-800/60 theme-text-muted text-xs font-black border-b theme-border">
                            <tr>
                                <th class="p-3.5">رقم البيعة</th>
                                <th class="p-3.5">التاريخ</th>
                                <th class="p-3.5">المشتري</th>
                                <th class="p-3.5">الكمية</th>
                                <th class="p-3.5">السعر</th>
                                <th class="p-3.5">الإجمالي</th>
                                <th class="p-3.5">الحالة / الخزينة</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y theme-border">
                            @forelse($sales as $sale)
                                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                                    <td class="p-3.5 font-mono text-xs font-bold text-amber-600">{{ $sale->sale_number }}</td>
                                    <td class="p-3.5 font-mono text-xs">{{ format_date($sale->date) }}</td>
                                    <td class="p-3.5 font-bold">{{ $sale->buyer?->name ?? 'مشتري نقدي عام' }}</td>
                                    <td class="p-3.5 font-semibold">
                                        {{ number_format($sale->quantity, 1) }} 
                                        <span class="text-xs theme-text-muted">{{ $sale->unit === 'ton' ? 'طن' : 'شيكارة' }}</span>
                                    </td>
                                    <td class="p-3.5 font-mono text-xs">{{ format_money($sale->unit_price) }}</td>
                                    <td class="p-3.5 font-mono font-extrabold text-emerald-600">{{ format_money($sale->total_amount) }}</td>
                                    <td class="p-3.5">
                                        @if($sale->is_paid)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-bold border border-emerald-500/20">
                                                <span>✓</span>
                                                <span>نقدي ({{ $sale->cashBox?->name ?? 'الخزينة' }})</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-rose-500/10 text-rose-700 dark:text-rose-300 text-xs font-bold border border-rose-500/20">
                                                <span>⏳</span>
                                                <span>آجل</span>
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-10 text-center theme-text-muted text-sm font-bold">
                                        لم يتم تسجيل أي مبيعات نشارة حتى الآن. استخدم النموذج لإضافة أول عملية بيع.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($sales->hasPages())
                    <div class="p-4 border-t theme-border">
                        {{ $sales->links() }}
                    </div>
                @endif
            </div>

        </div>

    </div>

</div>
@endsection
