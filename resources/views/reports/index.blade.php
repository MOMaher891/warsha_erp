@extends('layouts.app')

@section('title', 'مركز التقارير الشامل')

@section('content')
<div class="space-y-6" x-data="{ search: '' }">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                <span>📊</span> مركز التقارير الشامل والتحليلات
            </h1>
            <p class="text-gray-500 dark:text-gray-400 mt-1">
                منظومة تقارير متكاملة لجميع العمليات المالية، الإنتاجية، المخزنية، وأجور العمال مع إمكانية التصدير (PDF / Excel / طباعة)
            </p>
        </div>
        <div class="w-full sm:w-72">
            <input 
                type="text" 
                x-model="search" 
                placeholder="🔍 ابحث في التقارير المتاحة..." 
                class="form-input text-sm py-2"
            >
        </div>
    </div>

    <!-- بطاقات أقسام التقارير -->
    <div class="space-y-8">
        @foreach($categories as $catKey => $category)
            <div class="space-y-3">
                <div class="flex items-center gap-2 border-b border-gray-200 dark:border-gray-700 pb-2">
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ $category['title'] }}</h2>
                    <span class="badge bg-primary/10 text-primary text-xs">{{ count($category['reports']) }} تقرير</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    @foreach($category['reports'] as $reportKey => $reportInfo)
                        <a 
                            href="{{ route('reports.show', $reportKey) }}"
                            x-show="search === '' || '{{ $reportInfo['name'] }} {{ $reportInfo['desc'] }}'.toLowerCase().includes(search.toLowerCase())"
                            class="card p-5 hover:border-primary hover:shadow-md transition-all group block"
                        >
                            <div class="flex items-start justify-between">
                                <h3 class="font-bold text-gray-900 dark:text-white group-hover:text-primary transition-colors">
                                    {{ $reportInfo['name'] }}
                                </h3>
                                <span class="text-gray-300 dark:text-gray-600 group-hover:text-primary transition-colors text-lg">
                                    ⟵
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-2 line-clamp-2">
                                {{ $reportInfo['desc'] }}
                            </p>
                            <div class="mt-4 pt-3 border-t border-gray-100 dark:border-gray-800 flex items-center justify-between text-xs text-gray-400">
                                <span>PDF • Excel • Print</span>
                                <span class="font-semibold text-primary">عرض التقرير</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endsection
