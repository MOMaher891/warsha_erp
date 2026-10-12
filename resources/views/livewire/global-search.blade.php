<div class="relative w-full" x-data @click.away="$wire.resetSearch()">
    <!-- Search Input -->
    <div class="relative w-full z-50">
        <input type="text" 
               wire:model.live.debounce.250ms="query"
               placeholder="بحث سريع (عميل، أمر، صنف)..." 
               class="w-full h-10 sm:h-11 pr-8 sm:pr-10 pl-8 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-400 text-xs sm:text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500 transition-all">
        <span class="absolute right-2.5 sm:right-3.5 top-2.5 sm:top-3 text-slate-400 dark:text-slate-400 text-xs sm:text-sm pointer-events-none">🔍</span>
        @if(!empty($query))
            <button wire:click="resetSearch" type="button" class="absolute left-2.5 top-2.5 sm:top-3 w-5 h-5 flex items-center justify-center rounded-full bg-slate-200 dark:bg-slate-700 hover:bg-slate-300 dark:hover:bg-slate-600 text-slate-600 dark:text-slate-300 text-xs font-bold transition-colors" title="مسح">
                ✕
            </button>
        @endif
    </div>

    <!-- Search Results Dropdown -->
    @if($isOpen)
        <!-- Backdrop on mobile -->
        <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 sm:hidden" wire:click="resetSearch"></div>

        <div class="fixed inset-x-3 top-16 mt-2 sm:mt-2 sm:absolute sm:inset-x-auto sm:top-full sm:right-0 sm:left-auto sm:w-96 max-h-[75vh] overflow-y-auto bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-2xl p-3 z-50 divide-y divide-slate-100 dark:divide-slate-800 text-sm">
            
            <!-- Customers -->
            @if(count($customers) > 0)
                <div class="py-2">
                    <div class="text-xs font-black text-amber-600 dark:text-amber-400 px-3 py-1 uppercase tracking-wider">العملاء</div>
                    @foreach($customers as $c)
                        <a href="{{ route('customers.show', $c->id) }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-900 dark:text-white">
                            <div>
                                <span class="font-bold">{{ $c->name }}</span>
                                <span class="text-xs text-slate-400 dark:text-slate-400 block">{{ $c->primaryPhone() ?? $c->code }}</span>
                            </div>
                            <span class="text-xs font-bold {{ $c->balance > 0 ? 'text-rose-500 dark:text-rose-400' : 'text-emerald-500 dark:text-emerald-400' }}">
                                {{ format_money($c->balance) }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif

            <!-- Work Orders -->
            @if(count($orders) > 0)
                <div class="py-2">
                    <div class="text-xs font-black text-blue-600 dark:text-blue-400 px-3 py-1 uppercase tracking-wider">أوامر الشغل</div>
                    @foreach($orders as $o)
                        <a href="{{ route('orders.show', $o->id) }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-900 dark:text-white">
                            <div>
                                <span class="font-bold">{{ $o->order_number }}</span>
                                <span class="text-xs text-slate-400 dark:text-slate-400 block">{{ $o->customer?->name ?? 'نقدي' }}</span>
                            </div>
                            <span class="text-xs px-2 py-0.5 rounded-lg {{ $o->statusBadgeClass() }}">
                                {{ $o->statusLabel() }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif

            <!-- Inventory Items -->
            @if(count($items) > 0)
                <div class="py-2">
                    <div class="text-xs font-black text-purple-600 dark:text-purple-400 px-3 py-1 uppercase tracking-wider">المخزن والأصناف</div>
                    @foreach($items as $itm)
                        <div class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-900 dark:text-white">
                            <div>
                                <span class="font-bold">{{ $itm->name }}</span>
                                <span class="text-xs text-slate-400 dark:text-slate-400 block">رصيد: {{ format_qty($itm->current_stock, $itm->unit?->name) }}</span>
                            </div>
                            <span class="text-xs font-bold text-slate-600 dark:text-slate-300">
                                {{ format_money($itm->cost_price) }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif

            <!-- Workers -->
            @if(count($workers) > 0)
                <div class="py-2">
                    <div class="text-xs font-black text-emerald-600 dark:text-emerald-400 px-3 py-1 uppercase tracking-wider">العمال</div>
                    @foreach($workers as $w)
                        <a href="{{ route('workers.show', $w->id) }}" class="flex items-center justify-between px-3 py-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-900 dark:text-white">
                            <div>
                                <span class="font-bold">{{ $w->name }}</span>
                                <span class="text-xs text-slate-400 dark:text-slate-400 block">{{ $w->phone ?? '—' }}</span>
                            </div>
                            <span class="text-xs px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200">
                                {{ $w->payTypeLabel() }}
                            </span>
                        </a>
                    @endforeach
                </div>
            @endif

            @if(count($customers) === 0 && count($orders) === 0 && count($items) === 0 && count($workers) === 0)
                <div class="py-6 text-center text-slate-400 dark:text-slate-500 text-sm">
                    لم يتم العثور على أي نتائج مطابقة لـ "{{ $query }}"
                </div>
            @endif

        </div>
    @endif
</div>