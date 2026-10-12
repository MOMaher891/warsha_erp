@extends('layouts.app')

@section('content')
<div class="space-y-6 sm:space-y-8">

    <!-- Guide & Simulator Quick Banner -->
    <div class="p-4 sm:p-5 rounded-2xl sm:rounded-3xl bg-linear-to-r from-amber-500/15 via-amber-500/5 to-transparent border border-amber-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
        <div class="flex items-center gap-3.5">
            <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-xl shrink-0 shadow-sm">
                🧭
            </div>
            <div>
                <h4 class="font-extrabold text-sm sm:text-base text-slate-900 dark:text-white">دليل وخريطة تشغيل الورشة (مرجعك السريع)</h4>
                <p class="theme-text-muted text-xs">تعرف كيف تنفذ أي حركة يومية خطوة بخطوة بالروابط المباشرة والشرح العملي</p>
            </div>
        </div>
        <a href="{{ route('guide.index') }}" class="btn-primary h-10 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-2 shrink-0 whitespace-nowrap shadow-sm">
            <span>فتح دليل تشغيل الورشة ↗</span>
        </a>
    </div>

    <!-- 8 BIG ICON BUTTONS FOR OWNER -->
    <div>
        <h3 class="text-xs sm:text-sm font-black theme-text-muted mb-2.5 sm:mb-3 uppercase tracking-wider">الوصول السريع للعمليات الأساسية</h3>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-2.5 sm:gap-4">
            
            <a href="{{ route('orders.create') }}" 
               class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border hover:border-amber-500 hover:shadow-lg hover:shadow-amber-500/10 transition-all group text-center active:scale-95">
                <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-2xl bg-amber-50 dark:bg-amber-950/40 text-amber-600 flex items-center justify-center text-xl sm:text-2xl mb-1.5 sm:mb-2 group-hover:scale-110 transition-transform">
                    📋
                </div>
                <span class="font-extrabold text-xs sm:text-base">طلب جديد</span>
                <span class="text-[10px] sm:text-[11px] theme-text-muted">أمر شغل أو بيع</span>
            </a>

            <a href="{{ route('installments.collect') }}" 
               class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border hover:border-emerald-500 hover:shadow-lg hover:shadow-emerald-500/10 transition-all group text-center active:scale-95">
                <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 flex items-center justify-center text-xl sm:text-2xl mb-1.5 sm:mb-2 group-hover:scale-110 transition-transform">
                    💵
                </div>
                <span class="font-extrabold text-xs sm:text-base">تحصيل دفعة</span>
                <span class="text-[10px] sm:text-[11px] theme-text-muted">عربون أو قسط</span>
            </a>

            <a href="{{ route('treasury.expense.create') }}" 
               class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border hover:border-rose-500 hover:shadow-lg hover:shadow-rose-500/10 transition-all group text-center active:scale-95">
                <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-2xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center text-xl sm:text-2xl mb-1.5 sm:mb-2 group-hover:scale-110 transition-transform">
                    💸
                </div>
                <span class="font-extrabold text-xs sm:text-base">تسجيل مصروف</span>
                <span class="text-[10px] sm:text-[11px] theme-text-muted">بوفيه أو كهرباء</span>
            </a>

            <a href="{{ route('inventory.index') }}" 
               class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border hover:border-purple-500 hover:shadow-lg hover:shadow-purple-500/10 transition-all group text-center active:scale-95">
                <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-2xl bg-purple-50 dark:bg-purple-950/40 text-purple-600 flex items-center justify-center text-xl sm:text-2xl mb-1.5 sm:mb-2 group-hover:scale-110 transition-transform">
                    📦
                </div>
                <span class="font-extrabold text-xs sm:text-base">المخزن</span>
                <span class="text-[10px] sm:text-[11px] theme-text-muted">الخامات والنواقص</span>
            </a>

            <a href="{{ route('workers.attendance') }}" 
               class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border hover:border-blue-500 hover:shadow-lg hover:shadow-blue-500/10 transition-all group text-center active:scale-95">
                <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-2xl bg-blue-50 dark:bg-blue-950/40 text-blue-600 flex items-center justify-center text-xl sm:text-2xl mb-1.5 sm:mb-2 group-hover:scale-110 transition-transform">
                    👷
                </div>
                <span class="font-extrabold text-xs sm:text-base">العمال</span>
                <span class="text-[10px] sm:text-[11px] theme-text-muted">حضور والرواتب</span>
            </a>

            <a href="{{ route('customers.index') }}" 
               class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border hover:border-indigo-500 hover:shadow-lg hover:shadow-indigo-500/10 transition-all group text-center active:scale-95">
                <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-2xl bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 flex items-center justify-center text-xl sm:text-2xl mb-1.5 sm:mb-2 group-hover:scale-110 transition-transform">
                    👥
                </div>
                <span class="font-extrabold text-xs sm:text-base">العملاء</span>
                <span class="text-[10px] sm:text-[11px] theme-text-muted">كشوف الحسابات</span>
            </a>

            <a href="{{ route('treasury.index') }}" 
               class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border hover:border-teal-500 hover:shadow-lg hover:shadow-teal-500/10 transition-all group text-center active:scale-95">
                <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-2xl bg-teal-50 dark:bg-teal-950/40 text-teal-600 flex items-center justify-center text-xl sm:text-2xl mb-1.5 sm:mb-2 group-hover:scale-110 transition-transform">
                    💰
                </div>
                <span class="font-extrabold text-xs sm:text-base">الخزنة</span>
                <span class="text-[10px] sm:text-[11px] theme-text-muted">اليومية والرصيد</span>
            </a>

            <a href="{{ route('reports.index') }}" 
               class="flex flex-col items-center justify-center p-3 sm:p-4 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border hover:border-orange-500 hover:shadow-lg hover:shadow-orange-500/10 transition-all group text-center active:scale-95">
                <div class="w-11 h-11 sm:w-14 sm:h-14 rounded-2xl bg-orange-50 dark:bg-orange-950/40 text-orange-600 flex items-center justify-center text-xl sm:text-2xl mb-1.5 sm:mb-2 group-hover:scale-110 transition-transform">
                    📑
                </div>
                <span class="font-extrabold text-xs sm:text-base">التقارير</span>
                <span class="text-[10px] sm:text-[11px] theme-text-muted">كل كشوف النظام</span>
            </a>

        </div>
    </div>

    <!-- 6 SUMMARY CARDS -->
    <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 gap-2.5 sm:gap-4">
        
        <!-- Today's Sales -->
        <div class="p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border flex flex-col justify-between">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] sm:text-xs font-bold theme-text-muted">مبيعات اليوم</span>
                <span class="p-1.5 sm:p-2 rounded-xl bg-amber-500/10 text-amber-600 text-sm sm:text-base">📈</span>
            </div>
            <div>
                <p class="text-lg sm:text-2xl font-black text-amber-600 font-mono">{{ format_money($todaySales) }}</p>
                <p class="text-[10px] sm:text-[11px] theme-text-muted mt-0.5 sm:mt-1 truncate">أوامر ومبيعات المعرض</p>
            </div>
        </div>

        <!-- Today's Collections -->
        <div class="p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border flex flex-col justify-between">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] sm:text-xs font-bold theme-text-muted">تحصيلات اليوم</span>
                <span class="p-1.5 sm:p-2 rounded-xl bg-emerald-500/10 text-emerald-600 text-sm sm:text-base">💵</span>
            </div>
            <div>
                <p class="text-lg sm:text-2xl font-black text-emerald-600 font-mono">{{ format_money($todayCollections) }}</p>
                <p class="text-[10px] sm:text-[11px] theme-text-muted mt-0.5 sm:mt-1 truncate">النقدية المحصلة</p>
            </div>
        </div>

        <!-- Cash Balance -->
        <div class="p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border flex flex-col justify-between">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] sm:text-xs font-bold theme-text-muted">رصيد الخزينة</span>
                <span class="p-1.5 sm:p-2 rounded-xl bg-blue-500/10 text-blue-600 text-sm sm:text-base">🏦</span>
            </div>
            <div>
                <p class="text-lg sm:text-2xl font-black text-blue-600 font-mono">{{ format_money($cashBalance) }}</p>
                <p class="text-[10px] sm:text-[11px] theme-text-muted mt-0.5 sm:mt-1 truncate">السيولة المتاحة</p>
            </div>
        </div>

        <!-- Overdue Installments -->
        <div class="p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border flex flex-col justify-between {{ $overdueInstallmentsCount > 0 ? 'border-rose-400 bg-rose-50/20 dark:bg-rose-950/20' : '' }}">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] sm:text-xs font-bold theme-text-muted">أقساط متأخرة</span>
                <span class="p-1.5 sm:p-2 rounded-xl bg-rose-500/10 text-rose-600 text-sm sm:text-base">⚠️</span>
            </div>
            <div>
                <p class="text-lg sm:text-2xl font-black text-rose-600">{{ $overdueInstallmentsCount }} <span class="text-xs font-bold">قسط</span></p>
                <p class="text-[10px] sm:text-[11px] text-rose-500 font-bold mt-0.5 sm:mt-1 truncate font-mono">{{ format_money($overdueInstallmentsAmount) }}</p>
            </div>
        </div>

        <!-- Late Orders -->
        <div class="p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border flex flex-col justify-between {{ $lateOrdersCount > 0 ? 'border-amber-400 bg-amber-50/20 dark:bg-amber-950/20' : '' }}">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] sm:text-xs font-bold theme-text-muted">أوامر متأخرة</span>
                <span class="p-1.5 sm:p-2 rounded-xl bg-amber-500/10 text-amber-600 text-sm sm:text-base">⏳</span>
            </div>
            <div>
                <p class="text-lg sm:text-2xl font-black text-amber-600">{{ $lateOrdersCount }} <span class="text-xs font-bold">طلب</span></p>
                <p class="text-[10px] sm:text-[11px] theme-text-muted mt-0.5 sm:mt-1 truncate">تجاوزت التسليم</p>
            </div>
        </div>

        <!-- Low Stock Items -->
        <div class="p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl theme-bg-surface border theme-border flex flex-col justify-between {{ $lowStockCount > 0 ? 'border-purple-400 bg-purple-50/20 dark:bg-purple-950/20' : '' }}">
            <div class="flex items-center justify-between mb-1.5">
                <span class="text-[11px] sm:text-xs font-bold theme-text-muted">نواقص المخزن</span>
                <span class="p-1.5 sm:p-2 rounded-xl bg-purple-500/10 text-purple-600 text-sm sm:text-base">🚨</span>
            </div>
            <div>
                <p class="text-lg sm:text-2xl font-black text-purple-600">{{ $lowStockCount }} <span class="text-xs font-bold">صنف</span></p>
                <p class="text-[10px] sm:text-[11px] theme-text-muted mt-0.5 sm:mt-1 truncate">وصلت حد الطلب</p>
            </div>
        </div>

    </div>

    <!-- 2 SIMPLE CHARTS -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Weekly Sales & Income Chart -->
        <div class="p-4 sm:p-6 rounded-3xl theme-bg-surface border theme-border">
            <div class="flex items-center justify-between mb-4">
                <h4 class="font-extrabold text-base sm:text-lg">حركة المبيعات والتحصيلات (آخر 7 أيام)</h4>
                <span class="text-xs theme-text-muted">ج.م</span>
            </div>
            <div class="h-64 relative">
                <canvas id="weeklySalesChart"></canvas>
            </div>
        </div>

        <!-- Order Status Distribution Chart -->
        <div class="p-4 sm:p-6 rounded-3xl theme-bg-surface border theme-border">
            <div class="flex items-center justify-between mb-4">
                <h4 class="font-extrabold text-base sm:text-lg">حالة أوامر الشغل الجارية</h4>
                <span class="text-xs theme-text-muted">عدد الأوامر</span>
            </div>
            <div class="h-64 relative flex items-center justify-center">
                <canvas id="ordersStatusChart"></canvas>
            </div>
        </div>

    </div>

    <!-- RECENT WORK ORDERS & ACTIVITIES -->
    <div class="p-4 sm:p-6 rounded-3xl theme-bg-surface border theme-border">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h4 class="font-extrabold text-base sm:text-lg">أحدث أوامر الشغل والتصنيع</h4>
                <p class="text-xs theme-text-muted mt-0.5">متابعة سريعة لحالة الأوامر وتاريخ التسليم والمتبقي</p>
            </div>
            <a href="{{ route('orders.index') }}" class="btn-secondary text-xs">
                عرض جميع الأوامر ←
            </a>
        </div>

        <!-- Mobile Card View for Recent Orders -->
        <div class="block sm:hidden space-y-3">
            @forelse($recentOrders as $order)
                <div class="p-3.5 rounded-2xl border theme-border bg-slate-50/50 dark:bg-slate-800/30 space-y-2">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('orders.show', $order->id) }}" class="font-mono font-black text-amber-600 hover:underline text-xs">
                                    {{ $order->order_number }}
                                </a>
                                <span class="px-2 py-0.5 rounded-lg text-[10px] font-bold {{ $order->statusBadgeClass() }}">
                                    {{ $order->statusLabel() }}
                                </span>
                            </div>
                            <h5 class="font-bold text-sm text-slate-900 dark:text-white mt-1">
                                {{ $order->customer?->name ?? 'عميل نقدي' }}
                            </h5>
                        </div>
                        <div class="text-left shrink-0">
                            <span class="text-[10px] theme-text-muted block font-mono">
                                {{ format_date($order->expected_delivery_date) }}
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs py-1.5 border-t theme-border pt-1.5">
                        <div>
                            <span class="theme-text-muted text-[11px]">المتبقي:</span>
                            <span class="font-mono font-bold {{ $order->remaining_amount > 0 ? 'text-rose-500' : 'text-emerald-500' }}">
                                {{ format_money($order->remaining_amount) }}
                            </span>
                        </div>
                        <a href="{{ route('orders.show', $order->id) }}" class="btn-primary px-3 py-1.5 rounded-xl text-xs font-bold">
                            عرض التفاصيل 📋
                        </a>
                    </div>
                </div>
            @empty
                <div class="p-6 text-center theme-text-muted text-sm">
                    لا توجد أوامر شغل مسجلة حالياً.
                </div>
            @endforelse
        </div>

        <!-- Desktop Table View for Recent Orders -->
        <div class="hidden sm:block overflow-x-auto">
            <table class="w-full text-right min-w-[700px]">
                <thead class="text-xs font-black theme-text-muted border-b theme-border bg-slate-50/50 dark:bg-slate-800/30">
                    <tr>
                        <th class="py-3 px-4">رقم الأمر</th>
                        <th class="py-3 px-4 cell-wrap">العميل</th>
                        <th class="py-4 px-4">النوع</th>
                        <th class="py-3 px-4">تاريخ التسليم</th>
                        <th class="py-3 px-4">الإجمالي</th>
                        <th class="py-3 px-4">المتبقي</th>
                        <th class="py-3 px-4">الحالة</th>
                        <th class="py-3 px-4 text-center">إجراء</th>
                    </tr>
                </thead>
                <tbody class="divide-y theme-border text-sm">
                    @forelse($recentOrders as $order)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/50 transition-colors">
                            <td class="py-3 px-4 font-black font-mono text-amber-600">
                                <a href="{{ route('orders.show', $order->id) }}">{{ $order->order_number }}</a>
                            </td>
                            <td class="py-3 px-4 font-bold cell-wrap">
                                {{ $order->customer?->name ?? 'عميل نقدي' }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-xs px-2.5 py-1 rounded-lg font-bold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300">
                                    {{ $order->typeLabel() }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-xs font-semibold">
                                {{ format_date($order->expected_delivery_date) }}
                            </td>
                            <td class="py-3 px-4 font-bold font-mono">
                                {{ format_money($order->final_amount) }}
                            </td>
                            <td class="py-3 px-4 font-bold font-mono {{ $order->remaining_amount > 0 ? 'text-rose-500' : 'text-emerald-500' }}">
                                {{ format_money($order->remaining_amount) }}
                            </td>
                            <td class="py-3 px-4">
                                <span class="text-xs px-2.5 py-1 rounded-lg font-bold {{ $order->statusBadgeClass() }}">
                                    {{ $order->statusLabel() }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <a href="{{ route('orders.show', $order->id) }}" class="btn-secondary text-xs py-1 px-3">
                                    تفاصيل
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-8 text-center theme-text-muted">
                                لا توجد أوامر شغل مسجلة حالياً. انقر على "طلب جديد" بالأعلى لإنشاء أول أمر.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@push('scripts')
<script>
    (function() {
        let weeklyChart = null;
        let statusChart = null;

        function renderCharts() {
            if (typeof Chart === 'undefined') {
                setTimeout(renderCharts, 50);
                return;
            }

            const isDark = document.documentElement.classList.contains('dark');
            const textColor = isDark ? '#cbd5e1' : '#475569';
            const gridColor = isDark ? 'rgba(255, 255, 255, 0.08)' : 'rgba(0, 0, 0, 0.05)';

            // Weekly Sales Chart
            const weeklyCanvas = document.getElementById('weeklySalesChart');
            if (weeklyCanvas) {
                if (weeklyChart) weeklyChart.destroy();
                const weeklyCtx = weeklyCanvas.getContext('2d');
                weeklyChart = new Chart(weeklyCtx, {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($salesChartLabels) !!},
                        datasets: [
                            {
                                label: 'المبيعات (ج.م)',
                                data: {!! json_encode($salesChartValues) !!},
                                borderColor: '#d97706',
                                backgroundColor: isDark ? 'rgba(217, 119, 6, 0.2)' : 'rgba(217, 119, 6, 0.1)',
                                borderWidth: 3,
                                fill: true,
                                tension: 0.35,
                                pointBackgroundColor: '#d97706',
                                pointRadius: 4,
                                pointHoverRadius: 6
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: {
                                left: 16,
                                right: 16,
                                top: 6,
                                bottom: 4
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'top',
                                rtl: true,
                                labels: { color: textColor, font: { family: 'Cairo', weight: 'bold', size: 12 } }
                            },
                            tooltip: {
                                rtl: true,
                                textDirection: 'rtl',
                                titleFont: { family: 'Cairo', weight: 'bold' },
                                bodyFont: { family: 'Cairo' },
                                padding: 10,
                                cornerRadius: 10,
                                backgroundColor: isDark ? 'rgba(15, 23, 42, 0.95)' : 'rgba(255, 255, 255, 0.95)',
                                titleColor: isDark ? '#ffffff' : '#0f172a',
                                bodyColor: isDark ? '#cbd5e1' : '#334155',
                                borderColor: isDark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)',
                                borderWidth: 1,
                                callbacks: {
                                    label: function(ctx) {
                                        return 'المبيعات: ' + Number(ctx.parsed.y).toLocaleString() + ' ج.م';
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: gridColor },
                                ticks: {
                                    color: textColor,
                                    font: { family: 'Cairo', size: 10 },
                                    padding: 6,
                                    callback: function(value) {
                                        if (value >= 1000) {
                                            return (value / 1000) + 'k';
                                        }
                                        return value;
                                    }
                                }
                            },
                            x: {
                                grid: { display: false },
                                ticks: {
                                    color: textColor,
                                    font: { family: 'Cairo', size: 10 },
                                    padding: 4
                                }
                            }
                        }
                    }
                });
            }

            // Orders Status Doughnut
            const statusCanvas = document.getElementById('ordersStatusChart');
            if (statusCanvas) {
                if (statusChart) statusChart.destroy();
                const statusCtx = statusCanvas.getContext('2d');
                statusChart = new Chart(statusCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['جديد', 'قيد التنفيذ', 'جاهز للتسليم', 'تم التسليم'],
                        datasets: [{
                            data: [
                                {{ $ordersNew ?? 0 }},
                                {{ $ordersInProgress ?? 0 }},
                                {{ $ordersReady ?? 0 }},
                                {{ $ordersDelivered ?? 0 }}
                            ],
                            backgroundColor: ['#94a3b8', '#3b82f6', '#10b981', '#059669'],
                            borderWidth: 2,
                            borderColor: isDark ? '#1e293b' : '#ffffff'
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: {
                            padding: {
                                top: 6,
                                bottom: 6,
                                left: 10,
                                right: 10
                            }
                        },
                        plugins: {
                            legend: {
                                position: 'bottom',
                                rtl: true,
                                labels: {
                                    color: textColor,
                                    font: { family: 'Cairo', weight: 'bold', size: 11 },
                                    padding: 12,
                                    boxWidth: 12
                                }
                            },
                            tooltip: {
                                rtl: true,
                                textDirection: 'rtl',
                                titleFont: { family: 'Cairo', weight: 'bold' },
                                bodyFont: { family: 'Cairo' },
                                padding: 10,
                                cornerRadius: 10,
                                backgroundColor: isDark ? 'rgba(15, 23, 42, 0.95)' : 'rgba(255, 255, 255, 0.95)',
                                titleColor: isDark ? '#ffffff' : '#0f172a',
                                bodyColor: isDark ? '#cbd5e1' : '#334155',
                                borderColor: isDark ? 'rgba(255, 255, 255, 0.1)' : 'rgba(0, 0, 0, 0.1)',
                                borderWidth: 1
                            }
                        },
                        cutout: '70%'
                    }
                });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', renderCharts);
        } else {
            renderCharts();
        }

        // Re-render on theme toggle
        window.addEventListener('themeChanged', renderCharts);
    })();
</script>
@endpush
@endsection
