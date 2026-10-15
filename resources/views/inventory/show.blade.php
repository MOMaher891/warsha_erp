@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-black text-primary-var">{{ $item->name }}</h1>
                <span class="font-mono text-xs font-bold theme-text-muted">{{ $item->code }}</span>
                <span class="text-xs px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 font-bold">
                    {{ $item->category?->name }}
                </span>
            </div>
            <p class="theme-text-muted text-sm mt-1">كرت الصنف التفصيلي — حركة الوارد والمنصرف والهالك والتكلفة</p>
        </div>
        <div class="flex items-center gap-2">
            <form action="{{ route('inventory.destroy', $item->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف الصنف ({{ addslashes($item->name) }}) من المخزن؟');" class="inline">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50/60 dark:bg-rose-950/30 text-rose-600 dark:text-rose-400 hover:bg-rose-100 dark:hover:bg-rose-900/40 font-bold text-sm flex items-center gap-1.5 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                    <span>حذف الصنف</span>
                </button>
            </form>
            <a href="{{ route('inventory.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
                ← عودة للمخزن
            </a>
        </div>
    </div>

    <!-- Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4">
        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">الرصيد المتاح حالياً</span>
            <div class="mt-2 text-2xl font-black {{ $item->isLowStock() ? 'text-rose-600' : 'text-slate-800 dark:text-slate-100' }}">
                {{ format_qty($item->current_stock, $item->unit?->name) }}
            </div>
            @if($item->isLowStock())
                <span class="text-[11px] text-rose-500 font-bold block mt-1">أقل من حد الطلب ({{ format_qty($item->min_stock_alert) }})</span>
            @endif
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">متوسط التكلفة المرجحة</span>
            <div class="mt-2 text-2xl font-black text-amber-600">
                {{ format_money($item->cost_price) }}
            </div>
            <span class="text-[11px] theme-text-muted block mt-1">يعاد احتسابها مع كل شراء</span>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">إجمالي القيمة بالمخزن</span>
            <div class="mt-2 text-2xl font-black text-emerald-600">
                {{ format_money($item->current_stock * $item->cost_price) }}
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5">
            <span class="text-xs font-bold theme-text-muted">سعر البيع المقترح</span>
            <div class="mt-2 text-2xl font-black text-blue-600">
                {{ $item->sale_price > 0 ? format_money($item->sale_price) : '—' }}
            </div>
        </div>
    </div>

    <!-- Stock Movements Ledger -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4">
        <h3 class="text-base font-black text-primary-var border-b theme-border pb-3">سجل حركات كرت الصنف (وارد / صرف / هالك / تسوية)</h3>
        
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-3 px-3">التاريخ والوقت</th>
                        <th class="py-3 px-3">نوع الحركة</th>
                        <th class="py-3 px-3">الكمية</th>
                        <th class="py-3 px-3">سعر التكلفة</th>
                        <th class="py-3 px-3">الرصيد قبل</th>
                        <th class="py-3 px-3">الرصيد بعد</th>
                        <th class="py-3 px-3">السبب / الملاحظات</th>
                        <th class="py-3 px-3">المسؤول</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($movements as $m)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-2.5 px-3 font-mono text-xs">{{ $m->created_at->format('Y-m-d H:i') }}</td>
                            <td class="py-2.5 px-3 font-bold text-xs">
                                <span class="px-2 py-0.5 rounded-lg {{ in_array($m->movement_type, ['purchase_in', 'return']) ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300' }}">
                                    {{ $m->typeLabel() }}
                                </span>
                            </td>
                            <td class="py-2.5 px-3 font-black {{ in_array($m->movement_type, ['purchase_in', 'return']) ? 'text-emerald-600' : 'text-rose-600' }}">
                                {{ in_array($m->movement_type, ['purchase_in', 'return']) ? '+' : '-' }}{{ format_qty($m->quantity) }}
                            </td>
                            <td class="py-2.5 px-3 font-mono">{{ format_money($m->unit_cost) }}</td>
                            <td class="py-2.5 px-3 font-mono text-slate-500">{{ format_qty($m->stock_before) }}</td>
                            <td class="py-2.5 px-3 font-mono font-bold">{{ format_qty($m->stock_after) }}</td>
                            <td class="py-2.5 px-3 text-xs">{{ $m->reason ?? '—' }}</td>
                            <td class="py-2.5 px-3 text-xs theme-text-muted">{{ $m->user?->name ?? 'النظام' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center theme-text-muted">لا توجد حركات مسجلة لهذا الصنف حتى الآن.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pt-3 border-t theme-border">
            {{ $movements->links() }}
        </div>
    </div>

</div>
@endsection
