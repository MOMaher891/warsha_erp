@extends('layouts.app')

@section('content')
<div class="space-y-6">

    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-blue-600">شيت الحضور والغياب اليومي للورشة</h1>
            <p class="theme-text-muted text-sm">تسجيل حضور وغياب جميع العمال بنقرة واحدة لشاشة موحدة وترحيلها لمسير الرواتب</p>
        </div>
        <a href="{{ route('workers.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← عودة للعمال
        </a>
    </div>

    <!-- Date selector -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-5 flex flex-col sm:flex-row items-center justify-between gap-4">
        <form method="GET" action="{{ route('workers.attendance') }}" class="flex items-center gap-3 w-full sm:w-auto">
            <label class="text-sm font-bold shrink-0">تاريخ يوم الحضور:</label>
            <input type="date" name="date" value="{{ $date }}" onchange="this.form.submit()" class="h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
        </form>
        <span class="text-xs font-bold px-3 py-1.5 rounded-xl bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300">
            اليوم: {{ \Carbon\Carbon::parse($date)->locale('ar')->isoFormat('dddd، D MMMM YYYY') }}
        </span>
    </div>

    <!-- Attendance Sheet Form -->
    <form method="POST" action="{{ route('workers.attendance.save') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="date" value="{{ $date }}">

        <div class="theme-bg-surface border theme-border rounded-3xl p-6 space-y-4">
            <div class="divide-y theme-border">
                @foreach($workers as $worker)
                    @php
                        $currentStatus = $attendances[$worker->id]->status ?? 'present';
                    @endphp
                    <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4" x-data="{ status: '{{ $currentStatus }}' }">
                        <div>
                            <span class="font-extrabold text-base block">{{ $worker->name }}</span>
                            <span class="text-xs theme-text-muted">
                                نظام: {{ $worker->payTypeLabel() }} | المعدل: {{ format_money($worker->rate) }}
                            </span>
                            <input type="hidden" name="statuses[{{ $worker->id }}]" :value="status">
                        </div>

                        <!-- One-Click Radio Buttons Group -->
                        <div class="grid grid-cols-5 gap-1.5 sm:gap-2">
                            <button type="button" 
                                    @click="status = 'present'" 
                                    :class="status === 'present' ? 'bg-emerald-600 text-white shadow-md' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-emerald-50'" 
                                    class="h-11 px-3 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer">
                                حضور ✓
                            </button>

                            <button type="button" 
                                    @click="status = 'half_day'" 
                                    :class="status === 'half_day' ? 'bg-amber-500 text-white shadow-md' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-amber-50'" 
                                    class="h-11 px-2.5 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer">
                                نصف يوم ½
                            </button>

                            <button type="button" 
                                    @click="status = 'absent'" 
                                    :class="status === 'absent' ? 'bg-rose-600 text-white shadow-md' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-rose-50'" 
                                    class="h-11 px-3 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer">
                                غياب ✕
                            </button>

                            <button type="button" 
                                    @click="status = 'leave'" 
                                    :class="status === 'leave' ? 'bg-purple-600 text-white shadow-md' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-purple-50'" 
                                    class="h-11 px-3 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer">
                                إجازة 🌴
                            </button>

                            <button type="button" 
                                    @click="status = 'late'" 
                                    :class="status === 'late' ? 'bg-orange-500 text-white shadow-md' : 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:bg-orange-50'" 
                                    class="h-11 px-3 rounded-xl font-bold text-xs flex items-center justify-center transition-all cursor-pointer">
                                تأخير ⏱️
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="pt-6 border-t theme-border">
                <button type="submit" class="w-full h-14 btn-primary rounded-2xl font-black text-lg shadow-xl shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
                    <span>حفظ واعتماد شيت الحضور لليوم</span>
                    <span class="text-2xl">✓</span>
                </button>
            </div>
        </div>
    </form>

</div>
@endsection
