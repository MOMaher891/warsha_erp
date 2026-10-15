@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary-var">المخزن والخامات والأصناف</h1>
            <p class="theme-text-muted text-sm">متابعة أرصدة الأخشاب، الدهانات، الإكسسوارات، والمنتجات الجاهزة والتكلفة بالمتوسط المرجح</p>
        </div>
        <div class="grid grid-cols-1 sm:flex sm:items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('inventory.create') }}" class="btn-primary h-11 px-5 rounded-xl font-bold text-sm flex items-center justify-center gap-2 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>إضافة صنف جديد</span>
            </a>
            <a href="{{ route('inventory.stocktake') }}" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-11 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-xs whitespace-nowrap">
                <svg class="w-4 h-4 text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                <span>جرد المخزن الدوري</span>
            </a>
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div class="theme-bg-surface border theme-border rounded-3xl p-5 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold theme-text-muted">إجمالي القيمة التقديرية للمخزون</span>
                <p class="text-2xl font-black text-emerald-600 mt-1">{{ format_money($totalValuation) }}</p>
                <span class="text-[11px] theme-text-muted block mt-1">بالتكلفة المرجحة (Weighted Average)</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 flex items-center justify-center text-xl font-black">
                💰
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5 flex items-center justify-between {{ $lowStockCount > 0 ? 'border-rose-400 bg-rose-50/20' : '' }}">
            <div>
                <span class="text-xs font-bold theme-text-muted">نواقص دون حد الطلب</span>
                <p class="text-2xl font-black text-rose-600 mt-1">{{ $lowStockCount }} <span class="text-sm font-bold">صنف</span></p>
                <span class="text-[11px] text-rose-500 font-bold block mt-1">بحاجة للشراء وتجديد الرصيد</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center text-xl font-black">
                ⚠️
            </div>
        </div>

        <div class="theme-bg-surface border theme-border rounded-3xl p-5 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold theme-text-muted">أمانات خشب الشركات</span>
                <p class="text-base font-bold text-purple-600 mt-1">مخزون منفصل تماماً</p>
                <a href="{{ route('custody.index') }}" class="text-xs font-black text-primary-var hover:underline mt-1 block">عرض أمانات الشركات ←</a>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 flex items-center justify-center text-xl font-black">
                🪵
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-5">
        <form method="GET" action="{{ route('inventory.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="اسم الصنف، الكود، أو الباركود..." class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>
            <div>
                <select name="category_id" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">جميع الفئات</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <select name="type" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">جميع الأنواع</option>
                    <option value="raw_material" {{ request('type') === 'raw_material' ? 'selected' : '' }}>مواد خام (أخشاب ودهانات)</option>
                    <option value="finished_product" {{ request('type') === 'finished_product' ? 'selected' : '' }}>منتجات تامة (أثاث جاهز)</option>
                    <option value="accessory" {{ request('type') === 'accessory' ? 'selected' : '' }}>إكسسوارات ومسامير</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 h-11 rounded-xl text-sm font-bold">تصفية</button>
                <a href="{{ route('inventory.index') }}" class="px-4 h-11 rounded-xl border theme-border flex items-center justify-center text-sm font-bold hover:bg-slate-100 dark:hover:bg-slate-800">إلغاء</a>
            </div>
        </form>
    </div>

    <!-- Mobile Card View (Visible on small screens) -->
    <div class="block md:hidden space-y-3">
        @forelse($items as $itm)
            <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-xs relative">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div class="min-w-0">
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $itm->code }}</span>
                        <h3 class="font-bold text-base mt-1 text-slate-900 dark:text-white leading-tight">
                            <a href="{{ route('inventory.show', $itm->id) }}" class="hover:text-amber-600">{{ $itm->name }}</a>
                        </h3>
                        <span class="text-xs theme-text-muted">{{ $itm->category?->name ?? '—' }}</span>
                    </div>
                    <div class="text-left shrink-0">
                        <span class="inline-block px-2.5 py-1 rounded-xl text-xs font-black {{ $itm->isLowStock() ? 'bg-rose-100 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' : 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' }}">
                            {{ format_qty($itm->current_stock, $itm->unit?->name) }}
                        </span>
                        @if($itm->isLowStock())
                            <span class="text-rose-500 font-bold text-[10px] block mt-0.5 text-center">⚠️ ناقص!</span>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs py-2.5 my-2 border-y theme-border bg-slate-50/70 dark:bg-slate-800/40 rounded-xl px-3">
                    <div>
                        <span class="theme-text-muted block text-[11px]">متوسط التكلفة:</span>
                        <span class="font-mono font-bold">{{ format_money($itm->cost_price) }}</span>
                    </div>
                    <div>
                        <span class="theme-text-muted block text-[11px]">سعر البيع:</span>
                        <span class="font-mono font-bold text-emerald-600">{{ $itm->sale_price > 0 ? format_money($itm->sale_price) : '—' }}</span>
                    </div>
                    <div>
                        <span class="theme-text-muted block text-[11px]">إجمالي القيمة:</span>
                        <span class="font-bold text-slate-700 dark:text-slate-300">{{ format_money($itm->current_stock * $itm->cost_price) }}</span>
                    </div>
                    <div>
                        <span class="theme-text-muted block text-[11px]">حد الطلب:</span>
                        <span class="font-mono text-slate-500">{{ format_qty($itm->min_stock_alert, $itm->unit?->name) }}</span>
                    </div>
                </div>

                <div class="pt-1 flex items-center gap-2">
                    <a href="{{ route('inventory.show', $itm->id) }}" class="btn-primary flex-1 py-2.5 rounded-xl text-xs font-bold text-center block">
                        عرض كرت الصنف وحركاته 📦
                    </a>
                    <form action="{{ route('inventory.destroy', $itm->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف الصنف ({{ addslashes($itm->name) }}) من المخزن؟');" class="inline">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="h-10 px-3 rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50/60 dark:bg-rose-950/30 text-rose-600 dark:text-rose-400 hover:bg-rose-100 text-xs font-bold flex items-center justify-center gap-1 transition-colors" title="حذف الصنف">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                            <span>حذف</span>
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="theme-bg-surface border theme-border rounded-2xl p-6 text-center theme-text-muted">
                لم يتم العثور على أصناف مسجلة بالمخزن.
            </div>
        @endforelse

        <div class="p-3 theme-bg-surface border theme-border rounded-2xl">
            {{ $items->links() }}
        </div>
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
        <div class="mobile-scroll-hint">
            <span>جدول الأصناف</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm min-w-[750px]">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-4 px-4">كود الصنف</th>
                        <th class="py-4 px-4 cell-wrap">اسم الصنف والخامة</th>
                        <th class="py-4 px-4">الفئة</th>
                        <th class="py-4 px-4">الرصيد المتاح</th>
                        <th class="py-4 px-4">متوسط التكلفة</th>
                        <th class="py-4 px-4">سعر البيع</th>
                        <th class="py-4 px-4">إجمالي القيمة</th>
                        <th class="py-4 px-4">حد الطلب</th>
                        <th class="py-4 px-4 text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($items as $itm)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-mono text-xs font-bold">{{ $itm->code }}</td>
                            <td class="py-3.5 px-4 font-bold cell-wrap">
                                <a href="{{ route('inventory.show', $itm->id) }}" class="hover:text-amber-600">
                                    {{ $itm->name }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 text-xs font-semibold">{{ $itm->category?->name ?? '—' }}</td>
                            <td class="py-3.5 px-4 font-black">
                                <span class="{{ $itm->isLowStock() ? 'text-rose-600' : 'text-slate-800 dark:text-slate-100' }}">
                                    {{ format_qty($itm->current_stock, $itm->unit?->name) }}
                                </span>
                                @if($itm->isLowStock())
                                    <span class="text-rose-500 font-bold text-[11px] block">ناقص!</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-mono font-bold">{{ format_money($itm->cost_price) }}</td>
                            <td class="py-3.5 px-4 font-mono text-emerald-600 font-bold">
                                {{ $itm->sale_price > 0 ? format_money($itm->sale_price) : '—' }}
                            </td>
                            <td class="py-3.5 px-4 font-black text-slate-700 dark:text-slate-300">
                                {{ format_money($itm->current_stock * $itm->cost_price) }}
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs text-slate-400">
                                {{ format_qty($itm->min_stock_alert, $itm->unit?->name) }}
                            </td>
                            <td class="py-3.5 px-3 text-center whitespace-nowrap">
                                <div class="flex items-center justify-center gap-1.5">
                                    <a href="{{ route('inventory.show', $itm->id) }}" class="btn-primary px-2.5 py-1.5 rounded-xl text-xs font-bold inline-flex items-center gap-1" title="عرض كرت الصنف">
                                        <span>كرت الصنف</span>
                                        <span>📦</span>
                                    </a>
                                    <form action="{{ route('inventory.destroy', $itm->id) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من حذف الصنف ({{ addslashes($itm->name) }}) من المخزن؟');" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-xl border border-rose-200 dark:border-rose-900/60 bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 hover:bg-rose-100 text-xs font-bold inline-flex items-center gap-1 transition-colors" title="حذف الصنف">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                            <span>حذف</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-8 text-center theme-text-muted">لم يتم العثور على أصناف مسجلة بالمخزن.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t theme-border">
            {{ $items->links() }}
        </div>
    </div>

</div>
@endsection
