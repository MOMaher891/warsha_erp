@extends('layouts.app')

@section('title', 'تفاصيل كشف الرواتب ' . $payroll->payroll_number)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('workers.payrolls') }}" class="p-2 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200">←</a>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    مسير رواتب: <span class="text-primary font-mono">{{ $payroll->payroll_number }}</span>
                </h1>
                <span class="badge {{ $payroll->status === 'paid' ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/30 dark:text-amber-300' }}">
                    {{ $payroll->status === 'paid' ? 'تم الصرف من الخزينة' : 'مسودة بانتظار الاعتماد' }}
                </span>
            </div>
            <p class="text-gray-500 dark:text-gray-400 mt-1">
                الفترة من {{ format_date($payroll->start_date) }} إلى {{ format_date($payroll->end_date) }} ({{ $payroll->period_type === 'monthly' ? 'شهري' : ($payroll->period_type === 'weekly' ? 'أسبوعي' : 'يومي') }})
            </p>
        </div>
        <div class="flex gap-2">
            <button onclick="window.print()" class="btn-secondary">
                🖨️ طباعة المسير
            </button>
        </div>
    </div>

    <!-- بطاقات الإجماليات -->
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="card p-4">
            <div class="text-xs text-gray-500">إجمالي الأجور المستحقة</div>
            <div class="text-xl font-bold text-gray-900 dark:text-white mt-1">{{ format_money($payroll->items->sum('rate_pay')) }}</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-gray-500">إجمالي السلف والخصومات</div>
            <div class="text-xl font-bold text-rose-600 mt-1">{{ format_money($payroll->items->sum('advances_deducted') + $payroll->items->sum('deductions_total')) }}</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-gray-500">إجمالي التركيبات والمكافآت</div>
            <div class="text-xl font-bold text-blue-600 mt-1">{{ format_money($payroll->items->sum('installations_total') + $payroll->items->sum('bonuses_total')) }}</div>
        </div>
        <div class="card p-4">
            <div class="text-xs text-gray-500">صافي المسير المطلوب صرفه</div>
            <div class="text-xl font-bold text-emerald-600 mt-1">{{ format_money($payroll->total_amount) }}</div>
        </div>
    </div>

    <!-- بطاقة الصرف من الخزينة -->
    @if($payroll->status !== 'paid')
        <div class="card p-6 border-2 border-emerald-500/30 bg-emerald-50/20 dark:bg-emerald-950/10">
            <h2 class="text-lg font-bold text-gray-900 dark:text-white mb-3 flex items-center gap-2">
                <span>💵</span> اعتماد المسير وصرف الرواتب من الخزينة
            </h2>
            <form action="{{ route('workers.payrolls.approve', $payroll) }}" method="POST" class="flex flex-col sm:flex-row items-center gap-4">
                @csrf
                <div class="flex-1 w-full">
                    <label class="block text-sm font-semibold mb-1">اختر الخزينة / الصندوق للصرف</label>
                    <select name="cash_box_id" class="form-input" required>
                        @foreach($cashBoxes as $box)
                            <option value="{{ $box->id }}">{{ $box->name }} (الرصيد الحالي: {{ format_money($box->current_balance) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="pt-5 w-full sm:w-auto">
                    <button type="submit" class="btn-primary w-full justify-center bg-emerald-600 hover:bg-emerald-700 py-2.5 px-6" onclick="return confirm('هل أنت متأكد من صرف مسير الرواتب بالكامل وخصم المبلغ من الخزينة؟')">
                        اعتماد وصرف المسير الآن ({{ format_money($payroll->total_amount) }})
                    </button>
                </div>
            </form>
        </div>
    @else
        <div class="card p-4 bg-green-50 dark:bg-green-950/20 border border-green-200 dark:border-green-800 text-green-800 dark:text-green-300 flex items-center gap-3">
            <span class="text-2xl">✓</span>
            <div>
                <div class="font-bold">تم صرف هذا المسير بنجاح</div>
                <div class="text-xs mt-0.5">الصندوق: {{ $payroll->cashBox?->name ?? 'الخزينة الرئيسية' }} — تاريخ الصرف: {{ format_date($payroll->paid_date) }}</div>
            </div>
        </div>
    @endif

    <!-- جدول تفاصيل العمال في الكشف -->
    <div class="card overflow-hidden">
        <div class="p-4 bg-gray-50/50 dark:bg-gray-800/50 border-b border-gray-100 dark:border-gray-700">
            <h3 class="font-bold text-gray-800 dark:text-white">تفصيل رواتب العمال والبنود</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right">
                <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 text-xs">
                    <tr>
                        <th class="p-3">العامل</th>
                        <th class="p-3">نوع الحساب</th>
                        <th class="p-3">أيام العمل</th>
                        <th class="p-3">أجر الأيام / الأساسي</th>
                        <th class="p-3">مصنعيات / تركيبات (+)</th>
                        <th class="p-3">مكافآت (+)</th>
                        <th class="p-3">سلف مستردة (-)</th>
                        <th class="p-3">خصومات (-)</th>
                        <th class="p-3">صافي المستحق</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700 text-sm">
                    @foreach($payroll->items as $item)
                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/50">
                            <td class="p-3 font-bold text-gray-900 dark:text-white">
                                {{ $item->worker->name }}
                                <div class="text-xs text-gray-400 font-normal">{{ $item->worker->phone ?? '—' }}</div>
                            </td>
                            <td class="p-3 text-xs">
                                {{ $item->worker->pay_type === 'daily' ? 'يومية' : ($item->worker->pay_type === 'weekly' ? 'أسبوعي' : 'شهري') }}
                            </td>
                            <td class="p-3 font-semibold">{{ $item->days_worked }} يوم ({{ $item->half_days }} نصف يوم)</td>
                            <td class="p-3 font-mono">{{ format_money($item->rate_pay) }}</td>
                            <td class="p-3 font-mono text-blue-600">+{{ format_money($item->installations_total) }}</td>
                            <td class="p-3 font-mono text-emerald-600">+{{ format_money($item->bonuses_total) }}</td>
                            <td class="p-3 font-mono text-rose-500">-{{ format_money($item->advances_deducted) }}</td>
                            <td class="p-3 font-mono text-rose-500">-{{ format_money($item->deductions_total) }}</td>
                            <td class="p-3 font-bold text-base text-emerald-600">{{ format_money($item->net_payable) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
