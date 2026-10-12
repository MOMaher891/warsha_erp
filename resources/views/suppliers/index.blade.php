@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary-var">الموردون وفواتير المشتريات</h1>
            <p class="theme-text-muted text-sm">إدارة موردي الأخشاب والخامات، فواتير الشراء، مدفوعات الموردين، وكشوف الحسابات</p>
        </div>
        <a href="{{ route('suppliers.create') }}" class="btn-primary h-11 px-5 rounded-xl font-bold text-sm flex items-center justify-center gap-2 shadow-sm whitespace-nowrap w-full sm:w-auto">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
            <span>إضافة مورد جديد</span>
        </a>
    </div>

    <!-- Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="theme-bg-surface border theme-border rounded-3xl p-5 flex items-center justify-between">
            <div>
                <span class="text-xs font-bold theme-text-muted">إجمالي مستحقات الموردين الحالية</span>
                <p class="text-2xl font-black text-rose-600 mt-1">{{ format_money($totalPayables) }}</p>
                <span class="text-[11px] theme-text-muted mt-1 block">مبالغ مستحقة علينا لصالح الموردين</span>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center text-xl font-black">
                🚚
            </div>
        </div>
    </div>

    <!-- Mobile Card View (Visible on small screens) -->
    <div class="block md:hidden space-y-3">
        @forelse($suppliers as $s)
            <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-xs">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div>
                        <span class="font-mono text-xs font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">{{ $s->code }}</span>
                        <h4 class="font-bold text-base mt-1 text-slate-900 dark:text-white">
                            <a href="{{ route('suppliers.show', $s->id) }}" class="hover:text-amber-600">{{ $s->name }}</a>
                        </h4>
                        <span class="text-xs theme-text-muted">{{ $s->address ?? 'بدون عنوان' }}</span>
                    </div>
                    <div class="text-left shrink-0">
                        <span class="font-mono text-xs text-slate-500 block">{{ $s->phone ?? '—' }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs py-2.5 my-2 border-y theme-border bg-slate-50/70 dark:bg-slate-800/40 rounded-xl px-3">
                    <span class="theme-text-muted">الرصيد المستحق:</span>
                    <span class="font-black text-sm">
                        @if($s->balance > 0)
                            <span class="text-rose-600">{{ format_money($s->balance) }} <small>(له علينا)</small></span>
                        @elseif($s->balance < 0)
                            <span class="text-emerald-600">{{ format_money(abs($s->balance)) }} <small>(عليه لنا)</small></span>
                        @else
                            <span class="text-slate-400">0.00 ج.م (خالص)</span>
                        @endif
                    </span>
                </div>

                <div class="pt-1">
                    <a href="{{ route('suppliers.show', $s->id) }}" class="btn-primary w-full py-2.5 rounded-xl text-xs font-bold text-center block">
                        كشف الحساب وفواتير الشراء 📑
                    </a>
                </div>
            </div>
        @empty
            <div class="theme-bg-surface border theme-border rounded-2xl p-6 text-center theme-text-muted">
                لم يتم تسجيل أي موردين بعد.
            </div>
        @endforelse

        <div class="p-3 theme-bg-surface border theme-border rounded-2xl">
            {{ $suppliers->links() }}
        </div>
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
        <div class="mobile-scroll-hint">
            <span>جدول الموردين</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm min-w-[650px]">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-4 px-4">كود المورد</th>
                        <th class="py-4 px-4 cell-wrap">اسم المورد</th>
                        <th class="py-4 px-4">رقم الهاتف</th>
                        <th class="py-4 px-4 cell-wrap">العنوان</th>
                        <th class="py-4 px-4">الرصيد المستحق (له / عليه)</th>
                        <th class="py-4 px-4 text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($suppliers as $s)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-mono text-xs font-bold">{{ $s->code }}</td>
                            <td class="py-3.5 px-4 font-bold cell-wrap">
                                <a href="{{ route('suppliers.show', $s->id) }}" class="hover:text-amber-600">
                                    {{ $s->name }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs">{{ $s->phone ?? '—' }}</td>
                            <td class="py-3.5 px-4 text-slate-500 cell-wrap">{{ $s->address ?? '—' }}</td>
                            <td class="py-3.5 px-4 font-black">
                                @if($s->balance > 0)
                                    <span class="text-rose-600">{{ format_money($s->balance) }} <small>(له علينا)</small></span>
                                @elseif($s->balance < 0)
                                    <span class="text-emerald-600">{{ format_money(abs($s->balance)) }} <small>(عليه لنا)</small></span>
                                @else
                                    <span class="text-slate-400">0.00 ج.م (خالص)</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('suppliers.show', $s->id) }}" class="btn-primary px-3 py-1.5 rounded-xl text-xs font-bold inline-block">
                                    كشف الحساب والفواتير 📑
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center theme-text-muted">لم يتم تسجيل أي موردين بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t theme-border">
            {{ $suppliers->links() }}
        </div>
    </div>

</div>
@endsection
