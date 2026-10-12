@extends('layouts.app')

@section('header', 'الملف الشخصي وإعدادات الحساب')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Top Card / Header Banner -->
    <div class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-6">
        <div class="flex items-center gap-4 text-center sm:text-right flex-col sm:flex-row">
            <div class="w-20 h-20 rounded-2xl bg-gradient-to-tr from-amber-500 to-amber-400 text-white flex items-center justify-center font-black text-3xl shadow-lg shadow-amber-500/20 shrink-0">
                {{ mb_substr($user->name ?? 'م', 0, 1) }}
            </div>
            <div>
                <h1 class="text-2xl font-black tracking-tight">{{ $user->name }}</h1>
                <p class="theme-text-muted text-sm mt-0.5">{{ $user->email }}</p>
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2 mt-2">
                    <span class="px-3 py-1 rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-300 text-xs font-bold border border-amber-500/20">
                        {{ $user->roles->first()?->name ?? 'مدير النظام / المالك' }}
                    </span>
                    <span class="px-3 py-1 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 text-xs font-bold border border-emerald-500/20">
                        حساب نشط ✓
                    </span>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <a href="{{ route('settings.index') }}" class="px-4 py-2.5 rounded-xl border theme-border theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 text-xs font-bold transition-all">
                ⚙️ إعدادات النظام
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/40 dark:hover:bg-rose-900/50 dark:text-rose-300 text-xs font-bold transition-all">
                    🚪 تسجيل الخروج
                </button>
            </form>
        </div>
    </div>

    @if (session('success'))
        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-sm font-bold flex items-center gap-2">
            <span>✓</span>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-700 dark:text-rose-300 text-sm font-bold">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Profile & Password Form -->
    <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
        @csrf

        <!-- Section 1: Personal Details -->
        <div class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="border-b theme-border pb-4">
                <h2 class="text-lg font-black text-amber-600 flex items-center gap-2">
                    <span>👤</span>
                    <span>البيانات الأساسية للحساب</span>
                </h2>
                <p class="text-xs theme-text-muted mt-1">يمكنك تحديث اسمك والبريد الإلكتروني ورقم الهاتف المسجل</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold mb-2">الاسم الكامل <span class="text-rose-500">*</span></label>
                    <input type="text" 
                           name="name" 
                           value="{{ old('name', $user->name) }}" 
                           required 
                           class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">البريد الإلكتروني <span class="text-rose-500">*</span></label>
                    <input type="email" 
                           name="email" 
                           value="{{ old('email', $user->email) }}" 
                           required 
                           class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">رقم الهاتف أو الموبايل</label>
                    <input type="text" 
                           name="phone" 
                           value="{{ old('phone', $user->phone) }}" 
                           placeholder="مثال: 01012345678" 
                           class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">نوع الحساب والصلاحية</label>
                    <input type="text" 
                           disabled 
                           value="{{ $user->roles->first()?->name ?? 'المالك / المدير العام' }}" 
                           class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-100 dark:bg-slate-900 text-sm font-semibold text-slate-500 cursor-not-allowed">
                </div>
            </div>
        </div>

        <!-- Section 2: Password Security -->
        <div class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 shadow-sm space-y-6">
            <div class="border-b theme-border pb-4">
                <h2 class="text-lg font-black text-amber-600 flex items-center gap-2">
                    <span>🔒</span>
                    <span>الأمان وتغيير كلمة المرور</span>
                </h2>
                <p class="text-xs theme-text-muted mt-1">اترك هذه الحقول فارغة إذا كنت لا ترغب في تغيير كلمة المرور الحالية</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-bold mb-2">كلمة المرور الحالية</label>
                    <input type="password" 
                           name="current_password" 
                           placeholder="مطلوبة فقط عند التغيير" 
                           class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">كلمة المرور الجديدة</label>
                    <input type="password" 
                           name="password" 
                           placeholder="6 أحرف على الأقل" 
                           class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">تأكيد كلمة المرور الجديدة</label>
                    <input type="password" 
                           name="password_confirmation" 
                           placeholder="أعد كتابة كلمة المرور" 
                           class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </div>
        </div>

        <!-- Form Submit Button -->
        <div class="flex items-center justify-end gap-4 pt-2">
            <a href="{{ route('dashboard') }}" class="px-6 h-12 flex items-center rounded-xl border theme-border theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 text-sm font-bold transition-all">
                إلغاء
            </a>
            <button type="submit" class="btn-primary px-8 h-12 rounded-xl font-black text-sm shadow-lg shadow-amber-500/25 flex items-center gap-2">
                <span>حفظ التعديلات وتحديث البيانات</span>
                <span class="text-base">✓</span>
            </button>
        </div>
    </form>
</div>
@endsection
