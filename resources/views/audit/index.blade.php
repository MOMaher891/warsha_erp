@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-primary-var">سجل الرقابة والتدقيق (Audit Logs)</h1>
            <p class="theme-text-muted text-sm">تتبع تفصيلي لجميع العمليات الحساسة (إنشاء، تعديل، حذف، سداد، صرف مخزن، إقفال يومية)</p>
        </div>
        <div>
            <form action="{{ route('audit.clear') }}" method="POST" onsubmit="return confirm('تحذير: هل أنت متأكد تماماً من رغبتك في تنظيف ومسح كامل سجل الرقابة والتدقيق؟ لا يمكن استرجاع السجلات بعد المسح!')">
                @csrf
                @method('DELETE')
                <button type="submit" 
                        class="h-11 px-5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-sm flex items-center justify-center gap-2 shadow-sm transition-all cursor-pointer whitespace-nowrap">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                    <span>تنظيف</span>
                </button>
            </form>
        </div>
    </div>

    <!-- Filters -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-5">
        <form method="GET" action="{{ route('audit.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4">
            <div>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="بحث بالوصف أو نوع الحركة..." class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>
            <div>
                <select name="module" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">جميع الأقسام</option>
                    <option value="orders" {{ request('module') === 'orders' ? 'selected' : '' }}>أوامر الشغل</option>
                    <option value="customers" {{ request('module') === 'customers' ? 'selected' : '' }}>العملاء والمدفوعات</option>
                    <option value="inventory" {{ request('module') === 'inventory' ? 'selected' : '' }}>المخزن</option>
                    <option value="treasury" {{ request('module') === 'treasury' ? 'selected' : '' }}>الخزينة</option>
                    <option value="workers" {{ request('module') === 'workers' ? 'selected' : '' }}>العمال والرواتب</option>
                    <option value="settings" {{ request('module') === 'settings' ? 'selected' : '' }}>الإعدادات</option>
                </select>
            </div>
            <div>
                <select name="user_id" class="w-full h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                    <option value="">جميع المستخدمين</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1 h-11 rounded-xl text-sm font-bold">تصفية</button>
                <a href="{{ route('audit.index') }}" class="px-4 h-11 rounded-xl border theme-border flex items-center justify-center text-sm font-bold hover:bg-slate-100 dark:hover:bg-slate-800">إلغاء</a>
            </div>
        </form>
    </div>

    <!-- Mobile Card View (Visible on small screens) -->
    <div class="block md:hidden space-y-3">
        @forelse($logs as $log)
            <div class="theme-bg-surface border theme-border rounded-2xl p-4 shadow-xs">
                <div class="flex items-start justify-between gap-2 mb-1.5">
                    <div>
                        <span class="px-2 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-300">
                            {{ $log->module }}
                        </span>
                        <span class="font-bold text-amber-600 text-xs mr-2">{{ $log->action }}</span>
                    </div>
                    <span class="font-mono text-[11px] theme-text-muted">
                        {{ $log->created_at->format('Y-m-d H:i') }}
                    </span>
                </div>
                <p class="text-sm font-semibold text-slate-800 dark:text-slate-100 mt-1">
                    {{ $log->description }}
                </p>
                <div class="flex items-center justify-between text-xs text-slate-400 mt-2 pt-2 border-t theme-border">
                    <span>بواسطة: <strong class="text-slate-600 dark:text-slate-300">{{ $log->user?->name ?? 'النظام' }}</strong></span>
                    <span class="font-mono text-[11px]">{{ $log->ip_address }}</span>
                </div>
            </div>
        @empty
            <div class="theme-bg-surface border theme-border rounded-2xl p-6 text-center theme-text-muted">
                لا توجد سجلات تدقيق مسجلة.
            </div>
        @endforelse

        <div class="p-3 theme-bg-surface border theme-border rounded-2xl">
            {{ $logs->links() }}
        </div>
    </div>

    <!-- Desktop Table View (Hidden on mobile) -->
    <div class="hidden md:block theme-bg-surface border theme-border rounded-3xl overflow-hidden shadow-sm">
        <div class="mobile-scroll-hint">
            <span>سجل التدقيق والعمليات</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right text-sm min-w-[700px]">
                <thead>
                    <tr class="border-b theme-border bg-slate-50 dark:bg-slate-800/50 text-xs font-black theme-text-muted">
                        <th class="py-4 px-4">الوقت والتاريخ</th>
                        <th class="py-4 px-4">المستخدم</th>
                        <th class="py-4 px-4">القسم</th>
                        <th class="py-4 px-4">نوع الحركة</th>
                        <th class="py-4 px-4 cell-wrap">تفاصيل العملية</th>
                        <th class="py-4 px-4">عنوان IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border">
                    @forelse($logs as $log)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40">
                            <td class="py-3 px-4 font-mono text-xs">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                            <td class="py-3 px-4 font-bold">{{ $log->user?->name ?? 'النظام' }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 text-xs font-bold">
                                    {{ $log->module }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-bold text-amber-600">{{ $log->action }}</td>
                            <td class="py-3 px-4 cell-wrap">{{ $log->description }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-slate-400">{{ $log->ip_address }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center theme-text-muted">لا توجد سجلات تدقيق مسجلة.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4 border-t theme-border">
            {{ $logs->links() }}
        </div>
    </div>

</div>
@endsection
