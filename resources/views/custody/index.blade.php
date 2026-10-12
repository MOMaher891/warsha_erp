@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="{ receiveModalOpen: false, returnModalOpen: false, wasteModalOpen: false, selectedStock: null, maxQty: 0 }">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-purple-600">أمانات خشب الشركات (مخزون منفصل تماماً)</h1>
            <p class="theme-text-muted text-sm">خشب الشركات المودع بالورشة للتصنيع — لا يختلط إطلاقاً مع أصول ومخزون الورشة</p>
        </div>
        <button @click="receiveModalOpen = true" class="h-12 px-6 rounded-2xl bg-purple-600 hover:bg-purple-700 text-white font-black text-sm flex items-center gap-2 shadow-md">
            <span>+ استلام أمانة خشب جديدة</span>
        </button>
    </div>

    <!-- Alert Note -->
    <div class="p-4 rounded-3xl bg-purple-50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800 text-purple-900 dark:text-purple-200 text-xs font-bold flex items-center gap-3">
        <span class="text-xl">ℹ️</span>
        <span>قاعدة تشغيلية: خشب الشركات لا يُقيّم كأصل للورشة إطلاقاً، وتقتصر فواتير أوامر شغل الشركات على أجور المصنعية المتفق عليها فقط.</span>
    </div>

    <!-- Mobile Card View (Visible on small screens) -->
    <div class="block md:hidden space-y-3">
        @forelse($stocks as $stk)
            <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-xs">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div>
                        <h4 class="font-bold text-base text-slate-900 dark:text-white">
                            <a href="{{ route('customers.show', $stk->customer_id) }}" class="text-amber-600 hover:underline">
                                {{ $stk->customer->name }}
                            </a>
                        </h4>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="font-black text-sm text-slate-800 dark:text-slate-100">{{ $stk->wood_type }}</span>
                            @if($stk->dimensions)
                                <span class="text-xs font-mono text-slate-400">({{ $stk->dimensions }})</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-left shrink-0">
                        <span class="text-[10px] theme-text-muted block text-center">المتبقي:</span>
                        <span class="px-2.5 py-1 rounded-xl bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300 font-black text-sm block">
                            {{ format_qty($stk->remaining_qty) }} {{ $stk->unit }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-4 gap-1.5 text-xs py-2 my-2 border-y theme-border bg-slate-50/70 dark:bg-slate-800/40 rounded-xl px-2 text-center">
                    <div>
                        <span class="theme-text-muted block text-[10px]">الوارد:</span>
                        <span class="font-bold text-slate-700 dark:text-slate-200">{{ format_qty($stk->received_qty) }}</span>
                    </div>
                    <div>
                        <span class="text-amber-600 block text-[10px]">المستهلك:</span>
                        <span class="font-bold text-amber-600">{{ format_qty($stk->used_qty) }}</span>
                    </div>
                    <div>
                        <span class="text-blue-600 block text-[10px]">المرتجع:</span>
                        <span class="font-bold text-blue-600">{{ format_qty($stk->returned_qty) }}</span>
                    </div>
                    <div>
                        <span class="text-rose-600 block text-[10px]">الهالك:</span>
                        <span class="font-bold text-rose-600">{{ format_qty($stk->waste_qty) }}</span>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-1">
                    @if($stk->remaining_qty > 0)
                        <button @click="selectedStock = {{ $stk->id }}; maxQty = {{ $stk->remaining_qty }}; returnModalOpen = true" class="flex-1 py-2.5 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-950/40 dark:text-blue-300 font-bold text-xs text-center">
                            إرجاع للشركة ↩️
                        </button>
                        <button @click="selectedStock = {{ $stk->id }}; maxQty = {{ $stk->remaining_qty }}; wasteModalOpen = true" class="flex-1 py-2.5 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300 font-bold text-xs text-center">
                            تسجيل هالك ⚠️
                        </button>
                    @else
                        <span class="w-full py-2 text-center text-xs text-slate-400 font-bold block bg-slate-50 dark:bg-slate-800 rounded-xl">لا يوجد متبقي بالأمانة</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="theme-bg-surface border theme-border rounded-2xl p-6 text-center theme-text-muted">
                لا توجد أمانات خشب مسجلة حالياً.
            </div>
        @endforelse

        <div class="p-3 theme-bg-surface border theme-border rounded-2xl">
            {{ $stocks->links() }}
        </div>
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
        <div class="mobile-scroll-hint">
            <span>جدول أمانات خشب الشركات</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm min-w-[750px]">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-4 px-4 cell-wrap">اسم الشركة المودعة</th>
                        <th class="py-4 px-4">نوع الخشب</th>
                        <th class="py-4 px-4">المقاس / السمك</th>
                        <th class="py-4 px-4">الوحدة</th>
                        <th class="py-4 px-4">الوارد (أمانة)</th>
                        <th class="py-4 px-4 text-amber-600">المستهلك بالورشة</th>
                        <th class="py-4 px-4 text-blue-600">المرتجع للشركة</th>
                        <th class="py-4 px-4 text-rose-600">الهالك والتالف</th>
                        <th class="py-4 px-4 font-black text-purple-600">رصيد الأمانة المتبقي</th>
                        <th class="py-4 px-4 text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($stocks as $stk)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-bold cell-wrap">
                                <a href="{{ route('customers.show', $stk->customer_id) }}" class="text-amber-600 hover:underline">
                                    {{ $stk->customer->name }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 font-black">{{ $stk->wood_type }}</td>
                            <td class="py-3.5 px-4 text-xs">{{ $stk->dimensions ?? '—' }}</td>
                            <td class="py-3.5 px-4 text-xs theme-text-muted">{{ $stk->unit }}</td>
                            <td class="py-3.5 px-4 font-bold">{{ format_qty($stk->received_qty) }}</td>
                            <td class="py-3.5 px-4 font-bold text-amber-600">{{ format_qty($stk->used_qty) }}</td>
                            <td class="py-3.5 px-4 font-bold text-blue-600">{{ format_qty($stk->returned_qty) }}</td>
                            <td class="py-3.5 px-4 font-bold text-rose-600">{{ format_qty($stk->waste_qty) }}</td>
                            <td class="py-3.5 px-4 font-black text-purple-600 text-base">
                                {{ format_qty($stk->remaining_qty) }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($stk->remaining_qty > 0)
                                        <button @click="selectedStock = {{ $stk->id }}; maxQty = {{ $stk->remaining_qty }}; returnModalOpen = true" class="px-2.5 py-1.5 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 dark:bg-blue-950/40 dark:text-blue-300 font-bold text-xs" title="إرجاع خشب متبقي للشركة">
                                            إرجاع ↩️
                                        </button>
                                        <button @click="selectedStock = {{ $stk->id }}; maxQty = {{ $stk->remaining_qty }}; wasteModalOpen = true" class="px-2.5 py-1.5 rounded-xl bg-rose-50 text-rose-700 hover:bg-rose-100 dark:bg-rose-950/40 dark:text-rose-300 font-bold text-xs" title="تسجيل هالك">
                                            هالك ⚠️
                                        </button>
                                    @else
                                        <span class="text-xs text-slate-400">لا يوجد متبقي</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-8 text-center theme-text-muted">لا توجد أمانات خشب مسجلة حالياً.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t theme-border">
            {{ $stocks->links() }}
        </div>
    </div>

    <!-- RECEIVE CUSTODY MODAL -->
    <div x-show="receiveModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-lg w-full p-6 space-y-4 shadow-2xl" @click.away="receiveModalOpen = false">
            <h3 class="text-lg font-black text-purple-600">استلام أمانة خشب من شركة</h3>
            
            <form action="{{ route('custody.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">الشركة المودعة <span class="text-rose-500">*</span></label>
                    <select name="customer_id" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        <option value="">-- اختر الشركة --</option>
                        @foreach($companies as $cmp)
                            <option value="{{ $cmp->id }}">{{ $cmp->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">نوع الخشب <span class="text-rose-500">*</span></label>
                        <input type="text" name="wood_type" required placeholder="زان، إم دي إف، كونتر..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">المقاس / السمك</label>
                        <input type="text" name="dimensions" placeholder="18 ملم، 2 بوصة..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold mb-1">الكمية الواردة <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.001" min="0.001" name="quantity" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-black text-purple-600">
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">وحدة القياس</label>
                        <select name="unit" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                            <option value="لوح">لوح</option>
                            <option value="متر مكعب">متر مكعب (م³)</option>
                            <option value="متر مربع">متر مربع (م²)</option>
                            <option value="قطعة">قطعة</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات الاستلام</label>
                    <input type="text" name="notes" placeholder="رقم إذن استلام الشركة، حالة الخشب..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="flex gap-2 pt-2">
                    <button type="submit" class="btn-primary flex-1 h-12 rounded-xl font-bold text-sm bg-purple-600 hover:bg-purple-700">تأكيد الاستلام وقيد الأمانة</button>
                    <button type="button" @click="receiveModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- RETURN WOOD MODAL -->
    <div x-show="returnModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="returnModalOpen = false">
            <h3 class="text-lg font-black text-blue-600">إرجاع خشب أمانة متبقي للشركة</h3>
            
            <form :action="'/custody/' + selectedStock + '/return'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">الكمية المرتجعة <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.001" min="0.001" :max="maxQty" :value="maxQty" name="quantity" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-base font-black text-blue-600">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">ملاحظات الإرجاع</label>
                    <input type="text" name="notes" placeholder="تم الإرجاع بعد انتهاء أمر الشغل..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="w-full h-12 rounded-xl font-bold text-sm bg-blue-600 hover:bg-blue-700 text-white">تأكيد إرجاع الخشب للشركة</button>
                    <button type="button" @click="returnModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

    <!-- WASTE MODAL -->
    <div x-show="wasteModalOpen" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4" style="display: none;">
        <div class="theme-bg-surface border theme-border rounded-3xl max-w-md w-full p-6 space-y-4 shadow-2xl" @click.away="wasteModalOpen = false">
            <h3 class="text-lg font-black text-rose-600">تسجيل هالك خشب أمانة</h3>
            
            <form :action="'/custody/' + selectedStock + '/waste'" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold mb-1">الكمية الهالكة <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.001" min="0.001" :max="maxQty" name="quantity" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-base font-black text-rose-600">
                </div>
                <div>
                    <label class="block text-xs font-bold mb-1">سبب الهلاك والتفاصيل</label>
                    <input type="text" name="notes" required placeholder="عيوب تقطيع، عقد بالخشب، كسر..." class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
                <div class="flex gap-2 pt-2">
                    <button type="submit" class="w-full h-12 rounded-xl font-bold text-sm bg-rose-600 hover:bg-rose-700 text-white">تسجيل الهالك</button>
                    <button type="button" @click="wasteModalOpen = false" class="px-5 h-12 rounded-xl border theme-border text-sm font-bold">إلغاء</button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection
