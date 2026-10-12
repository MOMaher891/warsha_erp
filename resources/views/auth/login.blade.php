@extends('layouts.guest')

@section('content')
<div class="theme-bg-surface border theme-border rounded-3xl p-8 shadow-xl">
    <div class="text-center mb-8">
        <div class="inline-flex w-16 h-16 rounded-2xl bg-amber-500/10 text-amber-600 items-center justify-center text-3xl font-black mb-3 border border-amber-500/20 shadow-inner">
            🪑
        </div>
        <h1 class="text-2xl font-black text-primary-var">
            {{ setting('business_name', 'ورشة ومعرض الأثاث') }}
        </h1>
        <p class="theme-text-muted text-sm mt-1">
            {{ setting('login_subtitle', 'مرحباً بك! يرجى تسجيل الدخول لمتابعة العمل') }}
        </p>
    </div>

    @if ($errors->any())
        <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 text-sm font-bold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-bold mb-2">البريد الإلكتروني أو اسم الدخول</label>
            <input type="email" 
                   id="email" 
                   name="email" 
                   value="{{ old('email') }}" 
                   required 
                   autofocus
                   placeholder="admin@warsha.local"
                   class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
        </div>

        <div>
            <label for="password" class="block text-sm font-bold mb-2">كلمة المرور</label>
            <input type="password" 
                   id="password" 
                   name="password" 
                   required
                   placeholder="••••••••"
                   class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
        </div>

        <div class="flex items-center justify-between text-sm">
            <label class="flex items-center gap-2 cursor-pointer font-medium">
                <input type="checkbox" name="remember" class="w-4 h-4 rounded text-amber-600 focus:ring-amber-500">
                <span>تذكر تسجيل دخولي</span>
            </label>
        </div>

        <button type="submit" 
                class="w-full h-13 btn-primary rounded-xl font-black text-base shadow-lg shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98 transition-all">
            <span>تسجيل الدخول للنظام</span>
            <span class="text-xl">←</span>
        </button>
    </form>
</div>
@endsection
