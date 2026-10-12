@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <!-- Header & Quick Actions -->
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-primary-var">{{ $customer->name }}</h1>
                <span class="px-3 py-1 rounded-xl text-xs font-bold {{ $customer->type === 'company' ? 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300' : ($customer->type === 'workshop' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300') }}">
                    {{ $customer->type === 'company' ? 'شركة / مؤسسة' : ($customer->type === 'workshop' ? 'ورشة تصنيع' : 'عميل فردي') }}
                </span>
                <span class="font-mono text-xs font-bold theme-text-muted">{{ $customer->code }}</span>
            </div>
            <p class="theme-text-muted text-sm mt-1">{{ $customer->address ?? 'لا يوجد عنوان مسجل' }} — هاتف: {{ $customer->primaryPhone() ?? '—' }}</p>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('orders.create') }}?customer_id={{ $customer->id }}" class="btn-primary px-4 py-2.5 rounded-xl font-bold text-xs flex items-center gap-1.5 shadow-sm">
                <span>+ طلب جديد للعميل</span>
            </a>
            <a href="{{ route('installments.collect') }}?customer_id={{ $customer->id }}" class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs flex items-center gap-1.5 shadow-sm">
                <span>💵 تحصيل دفعة</span>
            </a>
            <button onclick="window.print()" class="px-4 py-2.5 rounded-xl border theme-border font-bold text-xs hover:bg-slate-100 dark:hover:bg-slate-800">
                🖨️ طباعة
            </button>
        </div>
    </div>

    <!-- Balance Summary Card -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">الرصيد الحالي المستحق</span>
            <div class="mt-2 text-2xl font-black {{ $customer->balance > 0 ? 'text-rose-600' : ($customer->balance < 0 ? 'text-emerald-600' : 'text-slate-400') }}">
                {{ format_money(abs($customer->balance)) }}
                <span class="text-xs font-bold">
                    {{ $customer->balance > 0 ? '(مطلوب منه - عليه)' : ($customer->balance < 0 ? '(دائن لصالحه - له)' : '(خالص)') }}
                </span>
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">الرصيد الافتتاحي</span>
            <div class="mt-2 text-xl font-black text-slate-700 dark:text-slate-300">
                {{ format_money($customer->opening_balance) }}
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">واتساب التواصل</span>
            <div class="mt-2 text-base font-bold text-emerald-600">
                @if($customer->whatsappPhone())
                    <a href="https://api.whatsapp.com/send?phone={{ preg_replace('/[^0-9]/', '', $customer->whatsappPhone()) }}" target="_blank" class="hover:underline flex items-center gap-1.5">
                        <span>📱 {{ $customer->whatsappPhone() }}</span>
                        <span class="text-xs bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 px-2 py-0.5 rounded-lg">مراسلة</span>
                    </a>
                @else
                    <span class="text-slate-400 text-sm">غير محدد</span>
                @endif
            </div>
        </div>
    </div>

    @if($customer->type === 'company')
        <!-- COMPANY PRICE LIST SECTION -->
        <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4">
            <div class="flex items-center justify-between border-b theme-border pb-3">
                <div>
                    <h3 class="font-black text-lg text-amber-600">جدول أسعار خدمات الشركة (مصنعية الباب، الشباك، المطبخ...)</h3>
                    <p class="text-xs theme-text-muted">الأسعار المتفق عليها للخدمات فقط (الخشب أمانة من الشركة)</p>
                </div>
            </div>

            <!-- Add price item -->
            <form action="{{ route('customers.price_list.save', $customer->id) }}" method="POST" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                @csrf
                <div class="sm:col-span-2">
                    <input type="text" name="service_item_name" required placeholder="بيان الخدمة (مثال: تصنيع باب شقة، شباك 2 ضلفة...)" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div>
                    <input type="number" step="0.01" name="unit_price" required placeholder="سعر المصنعية (ج.م)" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div>
                    <button type="submit" class="w-full btn-primary h-11 rounded-xl text-sm font-bold">+ إضافة / تحديث السعر</button>
                </div>
            </form>

            <div class="overflow-x-auto pt-2">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="border-b theme-border text-xs font-black theme-text-muted">
                            <th class="py-2.5 px-3">بند الخدمة</th>
                            <th class="py-2.5 px-3">سعر المصنعية المتفق عليه</th>
                            <th class="py-2.5 px-3">ملاحظات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y theme-border">
                        @forelse($customer->priceLists as $pl)
                            <tr>
                                <td class="py-2.5 px-3 font-bold">{{ $pl->service_item_name }}</td>
                                <td class="py-2.5 px-3 font-black text-emerald-600">{{ format_money($pl->unit_price) }}</td>
                                <td class="py-2.5 px-3 text-xs theme-text-muted">{{ $pl->notes ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-4 text-center text-xs theme-text-muted">لم يتم إدخال بنود في قائمة أسعار هذه الشركة بعد.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- COMPANY WOOD CUSTODY SUMMARY -->
        <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4">
            <h3 class="font-black text-lg text-purple-600">أمانات خشب الشركة المودعة بالورشة (منفصلة عن أصولنا)</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="border-b theme-border text-xs font-black theme-text-muted">
                            <th class="py-2.5 px-3">نوع الخشب</th>
                            <th class="py-2.5 px-3">المقاس / السمك</th>
                            <th class="py-2.5 px-3">الوارد (أمانة)</th>
                            <th class="py-2.5 px-3">المستهلك بالورشة</th>
                            <th class="py-2.5 px-3">المرتجع للشركة</th>
                            <th class="py-2.5 px-3">الهالك</th>
                            <th class="py-2.5 px-3 font-black text-purple-600">المتبقي أمانة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y theme-border">
                        @forelse($customer->custodyStocks as $cs)
                            <tr>
                                <td class="py-2.5 px-3 font-bold">{{ $cs->wood_type }}</td>
                                <td class="py-2.5 px-3">{{ $cs->dimensions ?? '—' }}</td>
                                <td class="py-2.5 px-3">{{ format_qty($cs->received_qty, $cs->unit) }}</td>
                                <td class="py-2.5 px-3 text-amber-600">{{ format_qty($cs->used_qty, $cs->unit) }}</td>
                                <td class="py-2.5 px-3 text-blue-600">{{ format_qty($cs->returned_qty, $cs->unit) }}</td>
                                <td class="py-2.5 px-3 text-rose-600">{{ format_qty($cs->waste_qty, $cs->unit) }}</td>
                                <td class="py-2.5 px-3 font-black text-purple-600">{{ format_qty($cs->remaining_qty, $cs->unit) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-4 text-center text-xs theme-text-muted">لا يوجد رصيد أمانات خشب مسجل لهذه الشركة حالياً.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- RUNNING STATEMENT (كشف حساب مع رصيد تراكمي) -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-5">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 border-b theme-border pb-4">
            <div>
                <h3 class="font-black text-lg text-primary-var">كشف حساب العميل التفصيلي (الرصيد التراكمي)</h3>
                <p class="text-xs theme-text-muted">سجل أوامر الشغل المضافة (عليه) والدفعات والتحصيلات (له)</p>
            </div>
            
            <form method="GET" action="{{ route('customers.show', $customer->id) }}" class="flex items-center gap-2">
                <input type="date" name="from_date" value="{{ $from }}" class="h-10 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                <span class="text-xs">إلى</span>
                <input type="date" name="to_date" value="{{ $to }}" class="h-10 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                <button type="submit" class="btn-primary h-10 px-4 rounded-xl text-xs font-bold">تحديث الفترة</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-3 px-3">التاريخ</th>
                        <th class="py-3 px-3">البيان</th>
                        <th class="py-3 px-3">رقم السند</th>
                        <th class="py-3 px-3 text-rose-600">عليه (أمر شغل)</th>
                        <th class="py-3 px-3 text-emerald-600">له (سداد / دفعة)</th>
                        <th class="py-3 px-3">الرصيد التراكمي</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($statement['rows'] as $row)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-2.5 px-3 font-mono text-xs">{{ $row['date'] }}</td>
                            <td class="py-2.5 px-3 font-semibold">{{ $row['desc'] }}</td>
                            <td class="py-2.5 px-3 font-mono text-xs text-slate-500">{{ $row['ref'] }}</td>
                            <td class="py-2.5 px-3 font-bold text-rose-600">{{ $row['debit'] }}</td>
                            <td class="py-2.5 px-3 font-bold text-emerald-600">{{ $row['credit'] }}</td>
                            <td class="py-2.5 px-3 font-black">{{ $row['balance'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center theme-text-muted">لا توجد حركات مسجلة للعميل خلال هذه الفترة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if(!empty($statement['totals']))
            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 flex flex-wrap items-center justify-between gap-4 text-sm font-bold">
                <div>إجمالي الأوامر: <span class="text-rose-600">{{ $statement['totals']['إجمالي الأوامر (عليه)'] ?? '0' }}</span></div>
                <div>إجمالي المسدد: <span class="text-emerald-600">{{ $statement['totals']['إجمالي السداد (له)'] ?? '0' }}</span></div>
                <div class="text-base font-black text-amber-700 dark:text-amber-400">الرصيد النهائي: {{ $statement['totals']['الرصيد النهائي'] ?? '0' }}</div>
            </div>
        @endif
    </div>

</div>
@endsection
