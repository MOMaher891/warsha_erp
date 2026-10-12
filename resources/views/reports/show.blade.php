@extends('layouts.app')

@section('title', $report['title'] ?? 'عرض التقرير')

@section('content')
<div class="space-y-6">
    <!-- شريط العنوان وأزرار التصدير -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('reports.index') }}" class="p-2 rounded-lg bg-gray-100 dark:bg-gray-800 hover:bg-gray-200 text-sm">
                    ← مركز التقارير
                </a>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                    {{ $report['title'] }}
                </h1>
            </div>
            <p class="text-gray-500 dark:text-gray-400 mt-1">
                الفترة المحددة: <span class="font-mono text-primary font-bold">{{ $report['period'] }}</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a 
                href="{{ route('reports.export.pdf', array_merge(['key' => $key], request()->query())) }}" 
                class="btn-secondary text-sm flex items-center gap-1.5"
            >
                <span>📄</span> تحميل PDF
            </a>
            <a 
                href="{{ route('reports.export.excel', array_merge(['key' => $key], request()->query())) }}" 
                class="btn-secondary text-sm flex items-center gap-1.5"
            >
                <span>📊</span> تصدير Excel
            </a>
            <a 
                href="{{ route('reports.print', array_merge(['key' => $key], request()->query())) }}" 
                target="_blank"
                class="btn-primary text-sm flex items-center gap-1.5"
            >
                <span>🖨️</span> طباعة فورية
            </a>
        </div>
    </div>

    <!-- نموذج الفلترة والتواريخ -->
    <div class="card p-4">
        <form method="GET" action="{{ route('reports.show', $key) }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold mb-1 text-gray-600 dark:text-gray-400">من تاريخ</label>
                <input 
                    type="date" 
                    name="from_date" 
                    value="{{ $filters['from_date'] ?? '' }}" 
                    class="form-input text-sm py-1.5"
                >
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1 text-gray-600 dark:text-gray-400">إلى تاريخ</label>
                <input 
                    type="date" 
                    name="to_date" 
                    value="{{ $filters['to_date'] ?? '' }}" 
                    class="form-input text-sm py-1.5"
                >
            </div>

            <button type="submit" class="btn-primary text-sm py-2 px-4">
                تحديث التقرير 🔄
            </button>
            <a href="{{ route('reports.show', $key) }}" class="btn-secondary text-sm py-2 px-3">
                إعادة ضبط
            </a>
        </form>
    </div>

    <!-- بطاقات الإجماليات وملخص الأرقام -->
    @if(!empty($report['totals']))
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            @foreach($report['totals'] as $totalLabel => $totalVal)
                <div class="card p-4 border border-gray-100 dark:border-gray-800">
                    <div class="text-xs text-gray-500 dark:text-gray-400 font-semibold">{{ $totalLabel }}</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-white mt-1 font-mono">
                        {{ is_numeric($totalVal) ? (str_contains($totalLabel, 'عدد') ? $totalVal : format_money($totalVal)) : $totalVal }}
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- جدول بيانات التقرير -->
    <div class="card overflow-hidden">
        <div class="mobile-scroll-hint">
            <span>بيانات التقرير</span>
            <span>اسحب أفقياً للمزيد ←</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead class="bg-gray-50 dark:bg-gray-800/80 text-gray-600 dark:text-gray-300 text-xs font-bold border-b border-gray-200 dark:border-gray-700">
                    <tr>
                        @foreach($report['columns'] as $col)
                            <th class="p-3 whitespace-nowrap">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700/60 text-sm">
                    @forelse($report['rows'] as $row)
                        <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-800/50 transition-colors">
                            @foreach($row as $cell)
                                <td class="p-3 whitespace-nowrap">
                                    {{ $cell }}
                                </td>
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($report['columns']) }}" class="p-12 text-center text-gray-400">
                                لا توجد سجلات مطابقة في هذا النطاق الزمني المحدد.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
