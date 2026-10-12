@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-purple-600">محضر الجرد الدوري وتسوية المخزن</h1>
            <p class="theme-text-muted text-sm">إدخال الرصيد الفعلي المعدود بالمستودع ومقارنته بالرصيد الدفتري واعتماد فروقات الجرد</p>
        </div>
        <a href="{{ route('inventory.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← عودة للمخزن
        </a>
    </div>

    <form method="POST" action="{{ route('inventory.stocktake.store') }}" class="space-y-6">
        @csrf

        <div class="theme-bg-surface border theme-border rounded-3xl p-6 flex flex-col sm:flex-row gap-4 justify-between items-center">
            <div class="flex items-center gap-3 w-full sm:w-auto">
                <label class="text-sm font-bold shrink-0">تاريخ إجراء الجرد:</label>
                <input type="date" name="date" value="{{ date('Y-m-d') }}" required class="h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>
            <div class="w-full sm:w-1/2">
                <input type="text" name="notes" placeholder="ملاحظات محضر الجرد (مثال: جرد نهاية الربع الأول)..." class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-6 overflow-hidden">
            <h3 class="text-base font-black text-primary-var border-b theme-border pb-3 mb-4">قائمة الأصناف وجدول الفروقات</h3>
            <div class="overflow-x-auto">
                <table class="w-full text-right text-sm">
                    <thead>
                        <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                            <th class="py-3 px-3">كود الصنف</th>
                            <th class="py-3 px-3">اسم الصنف والخامة</th>
                            <th class="py-3 px-3">الوحدة</th>
                            <th class="py-3 px-3">الرصيد الدفتري الحالي</th>
                            <th class="py-3 px-3 text-purple-600 font-black">الرصيد الفعلي (المعدود) <span class="text-rose-500">*</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y theme-border">
                        @foreach($items as $idx => $itm)
                            <tr>
                                <td class="py-3 px-3 font-mono text-xs font-bold">{{ $itm->code }}</td>
                                <td class="py-3 px-3 font-bold">{{ $itm->name }}</td>
                                <td class="py-3 px-3 text-xs theme-text-muted">{{ $itm->unit?->name }}</td>
                                <td class="py-3 px-3 font-black">{{ format_qty($itm->current_stock) }}</td>
                                <td class="py-3 px-3">
                                    <input type="hidden" name="items[{{ $idx }}][item_id]" value="{{ $itm->id }}">
                                    <input type="number" step="0.001" min="0" name="items[{{ $idx }}][actual_qty]" value="{{ $itm->current_stock }}" required class="w-36 h-11 px-3 rounded-xl border theme-border bg-white dark:bg-slate-800 text-sm font-black text-purple-600 focus:ring-2 focus:ring-purple-500">
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-8 border-t theme-border pt-6">
                <button type="submit" class="w-full h-14 btn-primary rounded-2xl font-black text-lg shadow-xl shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
                    <span>اعتماد محضر الجرد وتسوية الأرصدة بالمخزن تلقائياً</span>
                    <span class="text-2xl">✓</span>
                </button>
            </div>
        </div>

    </form>

</div>
@endsection
