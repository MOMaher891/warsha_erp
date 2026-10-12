@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary-var">العملاء وحساباتهم</h1>
            <p class="theme-text-muted text-sm">إدارة بيانات العملاء (أفراد وشركات)، متابعة المديونيات وكشوف الحسابات التراكمية</p>
        </div>
        <a href="{{ route('customers.create') }}" class="btn-primary h-11 px-5 rounded-xl font-bold text-sm flex items-center justify-center gap-2 shadow-sm whitespace-nowrap w-full sm:w-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            <span>إضافة عميل جديد</span>
        </a>
    </div>

    <!-- Filters -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-5">
        <form method="GET" action="{{ route('customers.index') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="بحث بالاسم، الكود، أو رقم الهاتف..." class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>
            <div>
                <select name="type" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">جميع أنواع العملاء</option>
                    <option value="individual" {{ request('type') === 'individual' ? 'selected' : '' }}>أفراد (زبائن المعرض)</option>
                    <option value="company" {{ request('type') === 'company' ? 'selected' : '' }}>شركات ومؤسسات (أمانات خشب)</option>
                    <option value="workshop" {{ request('type') === 'workshop' ? 'selected' : '' }}>ورش (تشغيل وتصنيع مشترك)</option>
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 h-11 rounded-xl text-sm font-bold">تصفية</button>
                <a href="{{ route('customers.index') }}" class="px-4 h-11 rounded-xl border theme-border flex items-center justify-center text-sm font-bold hover:bg-slate-100 dark:hover:bg-slate-800">إلغاء</a>
            </div>
        </form>
    </div>

    <!-- Mobile Card View (Visible on small screens) -->
    <div class="block md:hidden space-y-3">
        @forelse($customers as $c)
            <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-xs">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div>
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $c->code }}</span>
                        <h4 class="font-bold text-base mt-1 text-slate-900 dark:text-white">
                            <a href="{{ route('customers.show', $c->id) }}" class="hover:text-amber-600">{{ $c->name }}</a>
                        </h4>
                        <span class="text-xs theme-text-muted">{{ $c->address ?? 'لا يوجد عنوان مسجل' }}</span>
                    </div>
                    <div class="text-left shrink-0">
                        @if($c->type === 'company')
                            <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300">شركة</span>
                        @elseif($c->type === 'workshop')
                            <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">ورشة</span>
                        @else
                            <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">فرد</span>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs py-2.5 my-2 border-y theme-border bg-slate-50/70 dark:bg-slate-800/40 rounded-xl px-3">
                    <div>
                        <span class="theme-text-muted block text-[11px]">الهاتف والاتصال:</span>
                        <span class="font-mono font-bold text-slate-800 dark:text-slate-200">
                            {{ $c->primaryPhone() ?? '—' }}
                            @if($c->whatsappPhone())
                                <span class="text-emerald-500 font-bold" title="واتساب">📱</span>
                            @endif
                        </span>
                    </div>
                    <div class="text-left">
                        <span class="theme-text-muted block text-[11px]">الرصيد الحالي:</span>
                        <span class="font-black text-sm">
                            @if($c->balance > 0)
                                <span class="text-rose-600">{{ format_money($c->balance) }} <small>(عليه)</small></span>
                            @elseif($c->balance < 0)
                                <span class="text-emerald-600">{{ format_money(abs($c->balance)) }} <small>(له)</small></span>
                            @else
                                <span class="text-slate-400">0.00 ج.م (خالص)</span>
                            @endif
                        </span>
                    </div>
                </div>

                <div class="pt-1">
                    <a href="{{ route('customers.show', $c->id) }}" class="btn-primary w-full py-2.5 rounded-xl text-xs font-bold text-center block">
                        كشف الحساب والطلبات 📑
                    </a>
                </div>
            </div>
        @empty
            <div class="theme-bg-surface border theme-border rounded-2xl p-6 text-center theme-text-muted">
                لم يتم العثور على عملاء مسجلين.
            </div>
        @endforelse

        <div class="p-3 theme-bg-surface border theme-border rounded-2xl">
            {{ $customers->links() }}
        </div>
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
        <div class="mobile-scroll-hint">
            <span>جدول العملاء</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm min-w-[700px]">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-4 px-4">كود العميل</th>
                        <th class="py-4 px-4 cell-wrap">اسم العميل</th>
                        <th class="py-4 px-4">النوع</th>
                        <th class="py-4 px-4">الهاتف الرئيسي</th>
                        <th class="py-4 px-4 cell-wrap">العنوان</th>
                        <th class="py-4 px-4">الرصيد الحالي</th>
                        <th class="py-4 px-4 text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($customers as $c)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-mono text-xs font-bold">{{ $c->code }}</td>
                            <td class="py-3.5 px-4 font-bold cell-wrap">
                                <a href="{{ route('customers.show', $c->id) }}" class="hover:text-amber-600">
                                    {{ $c->name }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($c->type === 'company')
                                    <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300">شركة</span>
                                @elseif($c->type === 'workshop')
                                    <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">ورشة</span>
                                @else
                                    <span class="px-2.5 py-1 rounded-xl text-xs font-bold bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">فرد</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs">
                                {{ $c->primaryPhone() ?? '—' }}
                                @if($c->whatsappPhone())
                                    <span class="text-emerald-500 font-bold" title="واتساب مفعل">📱</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 cell-wrap">{{ $c->address ?? '—' }}</td>
                            <td class="py-3.5 px-4 font-black">
                                @if($c->balance > 0)
                                    <span class="text-rose-600">{{ format_money($c->balance) }} <small>(عليه)</small></span>
                                @elseif($c->balance < 0)
                                    <span class="text-emerald-600">{{ format_money(abs($c->balance)) }} <small>(له)</small></span>
                                @else
                                    <span class="text-slate-400">0.00 ج.م (خالص)</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('customers.show', $c->id) }}" class="btn-primary px-3 py-1.5 rounded-xl text-xs font-bold inline-block">
                                    كشف الحساب 📑
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center theme-text-muted">لم يتم العثور على عملاء مسجلين.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t theme-border">
            {{ $customers->links() }}
        </div>
    </div>

</div>
@endsection
