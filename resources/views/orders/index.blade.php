@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary-var">أوامر الشغل ومبيعات المعرض</h1>
            <p class="theme-text-muted text-sm">متابعة الأوامر الجديدة، قيد التنفيذ بالورشة، الجاهزة، والمسلّمة للعملاء</p>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('orders.create') }}" class="btn-primary h-11 px-5 rounded-xl font-bold text-sm flex items-center justify-center gap-2 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>إنشاء أمر شغل جديد</span>
            </a>
            <a href="{{ route('pos.index') }}" class="theme-bg-surface hover:bg-amber-50 dark:hover:bg-amber-950/30 text-amber-600 dark:text-amber-400 border border-amber-500/30 h-11 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-xs whitespace-nowrap">
                <svg class="w-4 h-4 text-amber-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                <span>بيع سريع (معرض)</span>
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-5">
        <form method="GET" action="{{ route('orders.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="رقم الأمر أو اسم العميل..." class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>
            <div>
                <select name="status" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">جميع الحالات</option>
                    <option value="new" {{ request('status') === 'new' ? 'selected' : '' }}>جديد</option>
                    <option value="in_progress" {{ request('status') === 'in_progress' ? 'selected' : '' }}>قيد التنفيذ (بالورشة)</option>
                    <option value="ready" {{ request('status') === 'ready' ? 'selected' : '' }}>جاهز للتسليم</option>
                    <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>تم التسليم</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>ملغي</option>
                </select>
            </div>
            <div>
                <select name="order_type" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">جميع أنواع الأوامر</option>
                    <option value="individual" {{ request('order_type') === 'individual' ? 'selected' : '' }}>عميل فردي (مواد ومصنعية)</option>
                    <option value="company" {{ request('order_type') === 'company' ? 'selected' : '' }}>شركة (أمانة خشب + مصنعية)</option>
                    <option value="subcontract" {{ request('order_type') === 'subcontract' ? 'selected' : '' }}>ورشة باطن خارجية</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 h-11 rounded-xl text-sm font-bold">تصفية</button>
                <a href="{{ route('orders.index') }}" class="px-4 h-11 rounded-xl border theme-border flex items-center justify-center text-sm font-bold hover:bg-slate-100 dark:hover:bg-slate-800">إلغاء</a>
            </div>
        </form>
    </div>

    <!-- Mobile Card View (Visible on small screens) -->
    <div class="block md:hidden space-y-3">
        @forelse($orders as $o)
            <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-xs">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('orders.show', $o->id) }}" class="font-mono font-black text-amber-600 hover:underline text-sm">
                                {{ $o->order_number }}
                            </a>
                            <span class="px-2 py-0.5 rounded-lg text-[11px] font-bold {{ $o->statusBadgeClass() }}">
                                {{ $o->statusLabel() }}
                            </span>
                        </div>
                        <h4 class="font-bold text-base mt-1 text-slate-900 dark:text-white">
                            {{ $o->customer?->name ?? 'عميل نقدي' }}
                        </h4>
                        <span class="text-xs theme-text-muted">{{ $o->typeLabel() }}</span>
                    </div>
                    <div class="text-left shrink-0">
                        <span class="text-xs theme-text-muted block text-[11px]">التسليم المتوقع:</span>
                        <span class="font-mono text-xs font-bold text-slate-700 dark:text-slate-200">
                            {{ format_date($o->expected_delivery_date) }}
                        </span>
                        @if(in_array($o->status, ['new', 'in_progress']) && $o->expected_delivery_date && \Carbon\Carbon::parse($o->expected_delivery_date)->isPast())
                            <span class="text-rose-500 font-bold text-[10px] block mt-0.5">⏱️ متأخر عن الموعد!</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 text-xs py-2.5 my-2 border-y theme-border bg-slate-50/70 dark:bg-slate-800/40 rounded-xl px-3 text-center">
                    <div>
                        <span class="theme-text-muted block text-[10px]">صافي الطلب:</span>
                        <span class="font-black text-xs text-slate-800 dark:text-slate-100">{{ format_money($o->final_amount) }}</span>
                    </div>
                    <div>
                        <span class="theme-text-muted block text-[10px]">المدفوع:</span>
                        <span class="font-black text-xs text-emerald-600">{{ format_money($o->paid_amount) }}</span>
                    </div>
                    <div>
                        <span class="theme-text-muted block text-[10px]">المتبقي:</span>
                        <span class="font-black text-xs {{ $o->remaining_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">{{ format_money($o->remaining_amount) }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    <a href="{{ route('orders.show', $o->id) }}" class="btn-primary flex-1 py-2.5 rounded-xl text-xs font-bold text-center">
                        عرض تفاصيل الطلب 📋
                    </a>
                    <a href="{{ route('orders.print_a4', $o->id) }}" target="_blank" title="طباعة فاتورة A4" class="p-2.5 rounded-xl border theme-border hover:bg-slate-100 dark:hover:bg-slate-800 text-xs text-center shrink-0">
                        🖨️
                    </a>
                </div>
            </div>
        @empty
            <div class="theme-bg-surface border theme-border rounded-2xl p-6 text-center theme-text-muted">
                لا توجد أوامر شغل مسجلة تطابق البحث.
            </div>
        @endforelse

        <div class="p-3 theme-bg-surface border theme-border rounded-2xl">
            {{ $orders->links() }}
        </div>
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
        <div class="mobile-scroll-hint">
            <span>جدول أوامر الشغل</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm min-w-[800px]">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-4 px-4">رقم الأمر</th>
                        <th class="py-4 px-4 cell-wrap">العميل</th>
                        <th class="py-4 px-4">تاريخ الطلب</th>
                        <th class="py-4 px-4">موعد التسليم</th>
                        <th class="py-4 px-4">النوع</th>
                        <th class="py-4 px-4">الحالة</th>
                        <th class="py-4 px-4">القيمة الصافية</th>
                        <th class="py-4 px-4">المدفوع</th>
                        <th class="py-4 px-4">المتبقي</th>
                        <th class="py-4 px-4 text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($orders as $o)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-mono font-black">
                                <a href="{{ route('orders.show', $o->id) }}" class="text-amber-600 hover:underline">
                                    {{ $o->order_number }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 font-bold cell-wrap">
                                {{ $o->customer?->name ?? 'عميل نقدي' }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs">{{ format_date($o->order_date) }}</td>
                            <td class="py-3.5 px-4 font-mono text-xs">
                                {{ format_date($o->expected_delivery_date) }}
                                @if(in_array($o->status, ['new', 'in_progress']) && $o->expected_delivery_date && \Carbon\Carbon::parse($o->expected_delivery_date)->isPast())
                                    <span class="text-rose-500 font-bold" title="متأخر">⏱️</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-xs font-bold">{{ $o->typeLabel() }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-bold {{ $o->statusBadgeClass() }}">
                                    {{ $o->statusLabel() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-black">{{ format_money($o->final_amount) }}</td>
                            <td class="py-3.5 px-4 font-bold text-emerald-600">{{ format_money($o->paid_amount) }}</td>
                            <td class="py-3.5 px-4 font-bold {{ $o->remaining_amount > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                {{ format_money($o->remaining_amount) }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('orders.show', $o->id) }}" class="btn-primary px-3 py-1.5 rounded-xl text-xs font-bold">
                                        عرض التفاصيل
                                    </a>
                                    <a href="{{ route('orders.print_a4', $o->id) }}" target="_blank" title="طباعة فاتورة A4" class="p-1.5 rounded-xl border theme-border hover:bg-slate-100 dark:hover:bg-slate-800 text-xs">
                                        🖨️
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-8 text-center theme-text-muted">لا توجد أوامر شغل مسجلة تطابق البحث.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t theme-border">
            {{ $orders->links() }}
        </div>
    </div>

</div>
@endsection
