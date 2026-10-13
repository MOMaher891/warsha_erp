@extends('layouts.app')

@section('title', 'كشوف رواتب العمال')

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <span>💰</span> كشوف الرواتب ومسيرات الأجور
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">توليد ومتابعة مسيرات الرواتب الدورية للعمال وسدادها من الخزينة</p>
        </div>
        <div>
            <a href="{{ route('workers.index') }}" class="btn-secondary">
                ← العودة لملفات العمال
            </a>
        </div>
    </div>

    <!-- بطاقة توليد كشف جديد -->
    <div class="card p-6 border-2 border-primary/20">
        <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
            <span>⚙️</span> احتساب وتوليد كشف رواتب جديد
        </h2>
        <form action="{{ route('workers.payrolls.generate') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4 items-end">
            @csrf
            <div>
                <label class="block text-sm font-semibold mb-1">نوع الكشف / الدورية</label>
                <select name="period_type" class="form-input">
                    <option value="daily">يومي</option>
                    <option value="weekly">أسبوعي</option>
                    <option value="monthly" selected>شهري</option>
                    <option value="piece">بالقطعة</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">تاريخ البداية</label>
                <input type="date" name="start_date" value="{{ now()->startOfMonth()->toDateString() }}" class="form-input" required>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">تاريخ النهاية</label>
                <input type="date" name="end_date" value="{{ now()->endOfMonth()->toDateString() }}" class="form-input" required>
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">ملاحظات / وصف</label>
                <input type="text" name="notes" placeholder="مثال: رواتب شهر {{ now()->translatedFormat('F Y') }}" class="form-input">
            </div>
            <div>
                <button type="submit" class="btn-primary w-full justify-center">
                    توليد الكشف الآن
                </button>
            </div>
        </form>
    </div>

    <!-- جدول الكشوفات السابقة -->
    <div class="card overflow-hidden">
        <div class="p-4 bg-gray-50/50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            <h3 class="font-bold text-gray-800 dark:text-white">سجل كشوفات الرواتب السابقة</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 text-xs">
                    <tr>
                        <th class="p-3">رقم الكشف</th>
                        <th class="p-3">الدورية</th>
                        <th class="p-3">الفترة (من - إلى)</th>
                        <th class="p-3">عدد العمال</th>
                        <th class="p-3">إجمالي الأجور</th>
                        <th class="p-3">الحالة</th>
                        <th class="p-3 text-center">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-sm">
                    @forelse($payrolls as $payroll)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50">
                            <td class="p-3 font-mono font-bold text-primary">{{ $payroll->payroll_number }}</td>
                            <td class="p-3">
                                @if($payroll->period_type === 'monthly')
                                    <span class="badge bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300">شهري</span>
                                @elseif($payroll->period_type === 'weekly')
                                    <span class="badge bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">أسبوعي</span>
                                @elseif($payroll->period_type === 'piece')
                                    <span class="badge bg-teal-100 text-teal-800 dark:bg-teal-900/30 dark:text-teal-300">بالقطعة</span>
                                @else
                                    <span class="badge bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">يومي</span>
                                @endif
                            </td>
                            <td class="p-3 font-mono">{{ format_date($payroll->start_date) }} ⟵ {{ format_date($payroll->end_date) }}</td>
                            <td class="p-3 font-semibold">{{ $payroll->items_count ?? $payroll->items->count() }} عامل</td>
                            <td class="p-3 font-bold text-emerald-600">{{ format_money($payroll->total_net_amount) }}</td>
                            <td class="p-3">
                                @if($payroll->status === 'paid')
                                    <span class="badge bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300">تم الصرف بالكامل</span>
                                @elseif($payroll->status === 'partially_paid')
                                    <span class="badge bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300">مصروف جزئياً</span>
                                @else
                                    <span class="badge bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">مسودة (غير معتمد)</span>
                                @endif
                            </td>
                            <td class="p-3 text-center">
                                <a href="{{ route('workers.payrolls.show', $payroll) }}" class="btn-secondary text-xs py-1.5 px-3">
                                    عرض التفاصيل والصرف 👁️
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-center text-gray-400">
                                لا توجد كشوفات رواتب سابقة بعد. استخدم النموذج أعلاه لاحتساب كشف الرواتب.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payrolls->hasPages())
            <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                {{ $payrolls->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
