@extends('layouts.app')

@section('content')
<div class="max-w-xl mx-auto">
    <div class="theme-bg-surface border theme-border rounded-3xl p-8 shadow-xl">
        <div class="mb-6">
            <h2 class="text-2xl font-black text-primary-var">تغيير كلمة المرور</h2>
            <p class="theme-text-muted text-sm mt-1">
                لحماية حسابك وبيانات المعرض، يرجى تعيين كلمة مرور جديدة قوية وسهلة التذكر بالنسبة لك.
            </p>
        </div>

        @if ($errors->any())
            <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 text-sm font-bold">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf

            <div>
                <label for="current_password" class="block text-sm font-bold mb-2">كلمة المرور الحالية</label>
                <input type="password" 
                       id="current_password" 
                       name="current_password" 
                       required 
                       class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>

            <div>
                <label for="password" class="block text-sm font-bold mb-2">كلمة المرور الجديدة</label>
                <input type="password" 
                       id="password" 
                       name="password" 
                       required 
                       placeholder="6 أحرف على الأقل"
                       class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-bold mb-2">تأكيد كلمة المرور الجديدة</label>
                <input type="password" 
                       id="password_confirmation" 
                       name="password_confirmation" 
                       required 
                       placeholder="أعد كتابة كلمة المرور الجديدة"
                       class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>

            <button type="submit" 
                    class="w-full h-13 btn-primary rounded-xl font-black text-base shadow-lg shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98 transition-all">
                <span>حفظ كلمة المرور الجديدة</span>
                <span class="text-xl">✓</span>
            </button>
        </form>
    </div>
</div>
@endsection
