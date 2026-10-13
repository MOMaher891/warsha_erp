@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary-var">العمال وشؤون الورشة</h1>
            <p class="theme-text-muted text-sm">إدارة الصنايعية والعمال، أنظمة الأجور (يومي / أسبوعي / شهري / بالقطعة)، ومتابعة الحضور والرواتب</p>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full sm:w-auto">
            <a href="{{ route('workers.create') }}" class="btn-primary h-11 px-5 rounded-xl font-bold text-sm flex items-center justify-center gap-2 shadow-sm whitespace-nowrap">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                <span>إضافة عامل جديد</span>
            </a>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:items-center">
                <a href="{{ route('workers.attendance') }}" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-11 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-xs whitespace-nowrap">
                    <svg class="w-4 h-4 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                    <span>شيت الحضور</span>
                </a>
                <a href="{{ route('workers.payrolls.index') }}" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-11 px-4 rounded-xl font-bold text-xs sm:text-sm flex items-center justify-center gap-2 shadow-xs whitespace-nowrap">
                    <svg class="w-4 h-4 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>مسيرات الرواتب</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Mobile Card View (Visible on small screens) -->
    <div class="block md:hidden space-y-3">
        @forelse($workers as $w)
            <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-xs">
                <div class="flex items-start justify-between gap-2 mb-2">
                    <div>
                        <h4 class="font-bold text-base text-slate-900 dark:text-white">
                            <a href="{{ route('workers.show', $w->id) }}" class="hover:text-amber-600">
                                {{ $w->name }}
                            </a>
                        </h4>
                        <span class="text-xs font-mono text-slate-500">{{ $w->phone ?? 'بدون هاتف' }}</span>
                    </div>
                    <div class="text-left shrink-0">
                        <span class="px-2.5 py-1 rounded-xl text-xs font-bold {{ $w->pay_type === 'piece' ? 'bg-teal-100 text-teal-800 dark:bg-teal-900/30 dark:text-teal-300' : ($w->pay_type === 'daily' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300' : ($w->pay_type === 'weekly' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300')) }}">
                            {{ $w->payTypeLabel() }}
                        </span>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs py-2.5 my-2 border-y theme-border bg-slate-50/70 dark:bg-slate-800/40 rounded-xl px-3">
                    <div>
                        <span class="theme-text-muted block text-[11px]">معدل الأجر:</span>
                        <span class="font-black text-emerald-600 text-sm">{{ $w->pay_type === 'piece' && (float)$w->rate == 0 ? 'حسب الأعمال' : format_money($w->rate) }}</span>
                    </div>
                    <div class="text-left">
                        <span class="theme-text-muted block text-[11px]">تاريخ التعيين:</span>
                        <span class="font-mono text-slate-700 dark:text-slate-300">{{ format_date($w->hire_date) }}</span>
                    </div>
                </div>

                <div class="pt-1">
                    <a href="{{ route('workers.show', $w->id) }}" class="btn-primary w-full py-2.5 rounded-xl text-xs font-bold text-center block">
                        ملف العامل وكشف الحساب والسلف 👷
                    </a>
                </div>
            </div>
        @empty
            <div class="theme-bg-surface border theme-border rounded-2xl p-6 text-center theme-text-muted">
                لم يتم تسجيل عمال بعد.
            </div>
        @endforelse

        <div class="p-3 theme-bg-surface border theme-border rounded-2xl">
            {{ $workers->links() }}
        </div>
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
        <div class="mobile-scroll-hint">
            <span>سجل العمال</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm min-w-[650px]">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-4 px-4 cell-wrap">اسم العامل</th>
                        <th class="py-4 px-4">رقم الهاتف</th>
                        <th class="py-4 px-4">نظام الأجر</th>
                        <th class="py-4 px-4">معدل الأجر (الراتب/اليومية/القطعة)</th>
                        <th class="py-4 px-4">تاريخ التعيين</th>
                        <th class="py-4 px-4">الحالة</th>
                        <th class="py-4 px-4 text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($workers as $w)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3.5 px-4 font-bold cell-wrap">
                                <a href="{{ route('workers.show', $w->id) }}" class="hover:text-amber-600">
                                    {{ $w->name }}
                                </a>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-xs">{{ $w->phone ?? '—' }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-xl text-xs font-bold {{ $w->pay_type === 'piece' ? 'bg-teal-100 text-teal-800 dark:bg-teal-900/30 dark:text-teal-300' : ($w->pay_type === 'daily' ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300' : ($w->pay_type === 'weekly' ? 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300' : 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300')) }}">
                                    {{ $w->payTypeLabel() }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-black text-emerald-600">{{ $w->pay_type === 'piece' && (float)$w->rate == 0 ? 'حسب الأعمال المنفذة' : format_money($w->rate) }}</td>
                            <td class="py-3.5 px-4 font-mono text-xs">{{ format_date($w->hire_date) }}</td>
                            <td class="py-3.5 px-4">
                                <span class="text-xs font-bold text-emerald-600">نشط بالورشة</span>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <a href="{{ route('workers.show', $w->id) }}" class="btn-primary px-3 py-1.5 rounded-xl text-xs font-bold inline-block">
                                    ملف العامل وكشف الحساب 👷
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center theme-text-muted">لم يتم تسجيل عمال بعد.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t theme-border">
            {{ $workers->links() }}
        </div>
    </div>

</div>
@endsection
