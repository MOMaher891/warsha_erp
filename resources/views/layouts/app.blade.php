<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? setting('business_name', 'ورشة - إدارة المعرض والورشة') }}</title>

    <!-- Prevent Dark Mode Flash & Persist User Preference -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme_mode');
            const userTheme = "{{ auth()->user()?->theme_mode ?? '' }}";
            const theme = savedTheme || (userTheme && userTheme !== 'null' ? userTheme : 'light');
            if (theme === 'dark') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>

    <!-- Dynamic Theme CSS Variables from Owner Settings -->
    <style>
        :root {
            --color-primary: {{ setting('color_primary', '#d97706') }};
            --color-primary-hover: {{ setting('color_primary_hover', '#b45309') }};
            --color-primary-light: {{ setting('color_primary_light', '#fef3c7') }};
            --color-primary-dark: {{ setting('color_primary_dark', '#92400e') }};
        }
        [x-cloak] { display: none !important; }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="theme-bg-page theme-text-main antialiased min-h-screen flex text-base selection:bg-amber-500 selection:text-white" 
      x-data="{ 
          sidebarOpen: false, 
          sidebarCollapsed: localStorage.getItem('sidebar_collapsed') !== 'false',
          toggleSidebar() {
              if (window.innerWidth < 1024) {
                  this.sidebarOpen = !this.sidebarOpen;
              } else {
                  this.sidebarCollapsed = !this.sidebarCollapsed;
                  localStorage.setItem('sidebar_collapsed', this.sidebarCollapsed);
              }
          }
      }">

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarOpen" 
         x-transition:enter="transition-opacity ease-linear duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-300"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false" 
         class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden" 
         style="display: none;"></div>

    <!-- Sidebar Navigation (Collapsible on Desktop, Off-canvas Drawer on Mobile) -->
    <aside :class="{
               'translate-x-0': sidebarOpen,
               'translate-x-full lg:translate-x-0': !sidebarOpen,
               'w-20': sidebarCollapsed,
               'w-72': !sidebarCollapsed
           }"
           class="fixed inset-y-0 right-0 z-50 h-screen max-h-screen theme-bg-sidebar border-l theme-border flex flex-col justify-between transition-all duration-300 ease-in-out">
        
        <!-- Brand Header -->
        <div class="h-16 sm:h-20 flex items-center justify-between px-3.5 sm:px-4 lg:px-5 border-b theme-border overflow-hidden shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 min-w-0" :class="sidebarCollapsed ? 'lg:justify-center lg:w-full' : ''">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center font-black text-xl sm:text-2xl shadow-inner border border-amber-500/20 shrink-0"
                     :title="sidebarCollapsed ? '{{ setting('business_name', setting('site_name', 'ورشة ومعرض الأثاث')) }}' : ''">
                    {{ setting('site_icon', '🪑') }}
                </div>
                <div class="min-w-0" x-show="!sidebarCollapsed" x-transition.opacity>
                    <h1 class="font-black text-base sm:text-lg tracking-tight truncate">{{ setting('business_name', setting('site_name', 'ورشة ومعرض الأثاث')) }}</h1>
                    <span class="text-xs theme-text-muted truncate block">{{ setting('site_subtitle', 'نظام إدارة المعرض والورشة') }}</span>
                </div>
            </a>
            <!-- Mobile Close Button -->
            <button @click="sidebarOpen = false" class="lg:hidden p-2 text-slate-400 hover:text-slate-600 dark:hover:text-white rounded-xl text-lg font-bold cursor-pointer" title="إغلاق القائمة">
                ✕
            </button>
            <!-- Desktop Collapse Toggle Button -->
            <button @click="toggleSidebar()" 
                    x-show="!sidebarCollapsed"
                    class="hidden lg:flex p-1.5 text-slate-400 hover:text-slate-600 dark:hover:text-white hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl transition-colors text-sm cursor-pointer" 
                    title="طي القائمة الجانبية">
                ⇥
            </button>
        </div>

        <!-- Navigation Links -->
        <nav class="flex-1 overflow-y-auto px-2.5 sm:px-3 py-3 space-y-1.5 text-[15px] font-semibold min-h-0"
             x-data="{
                 openGroup: null,
                 toggleGroup(group) {
                     if (this.sidebarCollapsed) {
                         this.sidebarCollapsed = false;
                         localStorage.setItem('sidebar_collapsed', 'false');
                     }
                     this.openGroup = (this.openGroup === group ? null : group);
                 }
             }">

            <!-- 1. لوحة التحكم (الرئيسية) - وصول مباشر دائم -->
            <a href="{{ route('dashboard') }}" 
               class="flex items-center gap-3.5 py-2.5 sm:py-3 rounded-2xl transition-colors {{ request()->routeIs('dashboard') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : 'px-4'"
               :title="sidebarCollapsed ? 'الرئيسية (لوحة التحكم)' : ''">
                <span class="text-xl shrink-0">📊</span>
                <span x-show="!sidebarCollapsed" x-transition.opacity class="truncate">الرئيسية (لوحة التحكم)</span>
            </a>

            <!-- خط فاصل -->
            <div class="my-1.5 border-t theme-border/60"></div>

            <!-- GROUP 1: المعرض والمبيعات -->
            @php
                $isSalesActive = request()->routeIs('orders.*', 'pos.*', 'customers.*', 'installments.*');
            @endphp
            <div class="space-y-1">
                <button type="button"
                        @click="toggleGroup('sales')"
                        class="w-full flex items-center justify-between gap-3 py-2.5 sm:py-3 rounded-2xl transition-all cursor-pointer {{ $isSalesActive ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold border border-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : 'px-3.5'"
                        :title="sidebarCollapsed ? 'المعرض والمبيعات' : ''">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="text-xl shrink-0">🛋️</span>
                        <span x-show="!sidebarCollapsed" x-transition.opacity class="truncate text-[15px]">المعرض والمبيعات</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0" x-show="!sidebarCollapsed" x-transition.opacity>
                        @if($isSalesActive)
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        @endif
                        <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" 
                             :class="openGroup === 'sales' ? 'rotate-180 text-amber-500' : ''" 
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                <div x-show="openGroup === 'sales' && !sidebarCollapsed" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-1"
                     class="space-y-1 mr-3 pr-2.5 border-r-2 border-amber-500/25 dark:border-amber-500/30">
                    
                    <a href="{{ route('orders.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('orders.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">📋</span>
                        <span class="truncate">أوامر الشغل والمعرض</span>
                    </a>

                    <a href="{{ route('pos.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('pos.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">⚡</span>
                        <span class="truncate">نقطة بيع المعرض (POS)</span>
                    </a>

                    <a href="{{ route('customers.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('customers.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">👥</span>
                        <span class="truncate">العملاء والحسابات</span>
                    </a>

                    <a href="{{ route('installments.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('installments.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">💳</span>
                        <span class="truncate">الأقساط والتحصيل</span>
                    </a>
                </div>
            </div>

            <!-- GROUP 2: المخزن والمشتريات -->
            @php
                $isInventoryActive = request()->routeIs('inventory.*', 'custody.*', 'suppliers.*', 'sawdust.*');
            @endphp
            <div class="space-y-1">
                <button type="button"
                        @click="toggleGroup('inventory')"
                        class="w-full flex items-center justify-between gap-3 py-2.5 sm:py-3 rounded-2xl transition-all cursor-pointer {{ $isInventoryActive ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold border border-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : 'px-3.5'"
                        :title="sidebarCollapsed ? 'المخزن والمشتريات' : ''">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="text-xl shrink-0">📦</span>
                        <span x-show="!sidebarCollapsed" x-transition.opacity class="truncate text-[15px]">المخزن والمشتريات</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0" x-show="!sidebarCollapsed" x-transition.opacity>
                        @if($isInventoryActive)
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        @endif
                        <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" 
                             :class="openGroup === 'inventory' ? 'rotate-180 text-amber-500' : ''" 
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                <div x-show="openGroup === 'inventory' && !sidebarCollapsed" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-1"
                     class="space-y-1 mr-3 pr-2.5 border-r-2 border-amber-500/25 dark:border-amber-500/30">
                    
                    <a href="{{ route('inventory.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('inventory.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">📦</span>
                        <span class="truncate">المخزن والأصناف</span>
                    </a>

                    <a href="{{ route('custody.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('custody.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">🪵</span>
                        <span class="truncate">أمانات خشب الشركات</span>
                    </a>

                    <a href="{{ route('suppliers.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('suppliers.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">🚚</span>
                        <span class="truncate">الموردون والمشتريات</span>
                    </a>

                    <a href="{{ route('sawdust.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('sawdust.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">🍂</span>
                        <span class="truncate">مبيعات النشارة</span>
                    </a>
                </div>
            </div>

            <!-- GROUP 3: الورشة والإنتاج -->
            @php
                $isWorkshopActive = request()->routeIs('workshops.*', 'workers.*');
            @endphp
            <div class="space-y-1">
                <button type="button"
                        @click="toggleGroup('workshop')"
                        class="w-full flex items-center justify-between gap-3 py-2.5 sm:py-3 rounded-2xl transition-all cursor-pointer {{ $isWorkshopActive ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold border border-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : 'px-3.5'"
                        :title="sidebarCollapsed ? 'الورشة والإنتاج' : ''">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="text-xl shrink-0">🔨</span>
                        <span x-show="!sidebarCollapsed" x-transition.opacity class="truncate text-[15px]">الورشة والإنتاج</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0" x-show="!sidebarCollapsed" x-transition.opacity>
                        @if($isWorkshopActive)
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        @endif
                        <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" 
                             :class="openGroup === 'workshop' ? 'rotate-180 text-amber-500' : ''" 
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                <div x-show="openGroup === 'workshop' && !sidebarCollapsed" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-1"
                     class="space-y-1 mr-3 pr-2.5 border-r-2 border-amber-500/25 dark:border-amber-500/30">
                    
                    <a href="{{ route('workshops.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('workshops.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">⚙️</span>
                        <span class="truncate">الورش الخارجية (الباطن)</span>
                    </a>

                    <a href="{{ route('workers.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('workers.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">👷</span>
                        <span class="truncate">العمال ومسير الرواتب</span>
                    </a>
                </div>
            </div>

            <!-- GROUP 4: المالية والتقارير -->
            @php
                $isFinanceActive = request()->routeIs('treasury.*', 'reports.*');
            @endphp
            <div class="space-y-1">
                <button type="button"
                        @click="toggleGroup('finance')"
                        class="w-full flex items-center justify-between gap-3 py-2.5 sm:py-3 rounded-2xl transition-all cursor-pointer {{ $isFinanceActive ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold border border-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : 'px-3.5'"
                        :title="sidebarCollapsed ? 'المالية والتقارير' : ''">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="text-xl shrink-0">💰</span>
                        <span x-show="!sidebarCollapsed" x-transition.opacity class="truncate text-[15px]">المالية والتقارير</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0" x-show="!sidebarCollapsed" x-transition.opacity>
                        @if($isFinanceActive)
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        @endif
                        <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" 
                             :class="openGroup === 'finance' ? 'rotate-180 text-amber-500' : ''" 
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                <div x-show="openGroup === 'finance' && !sidebarCollapsed" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-1"
                     class="space-y-1 mr-3 pr-2.5 border-r-2 border-amber-500/25 dark:border-amber-500/30">
                    
                    <a href="{{ route('treasury.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('treasury.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">💰</span>
                        <span class="truncate">الخزينة والمصروفات</span>
                    </a>

                    <a href="{{ route('reports.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('reports.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">📑</span>
                        <span class="truncate">مركز التقارير الشامل</span>
                    </a>
                </div>
            </div>

            <!-- GROUP 5: النظام والإدارة -->
            @php
                $isSystemActive = request()->routeIs('guide.*', 'settings.*', 'audit.*');
            @endphp
            <div class="space-y-1">
                <button type="button"
                        @click="toggleGroup('system')"
                        class="w-full flex items-center justify-between gap-3 py-2.5 sm:py-3 rounded-2xl transition-all cursor-pointer {{ $isSystemActive ? 'bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold border border-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                        :class="sidebarCollapsed ? 'lg:justify-center lg:px-2' : 'px-3.5'"
                        :title="sidebarCollapsed ? 'النظام والإدارة' : ''">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="text-xl shrink-0">⚙️</span>
                        <span x-show="!sidebarCollapsed" x-transition.opacity class="truncate text-[15px]">النظام والإدارة</span>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0" x-show="!sidebarCollapsed" x-transition.opacity>
                        @if($isSystemActive)
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        @endif
                        <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" 
                             :class="openGroup === 'system' ? 'rotate-180 text-amber-500' : ''" 
                             fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                        </svg>
                    </div>
                </button>

                <div x-show="openGroup === 'system' && !sidebarCollapsed" 
                     x-cloak
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 -translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 -translate-y-1"
                     class="space-y-1 mr-3 pr-2.5 border-r-2 border-amber-500/25 dark:border-amber-500/30">
                    
                    <a href="{{ route('guide.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('guide.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">🧭</span>
                        <span class="truncate">دليل تشغيل الورشة (مرجعك)</span>
                    </a>

                    <a href="{{ route('settings.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('settings.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">⚙️</span>
                        <span class="truncate">إعدادات النظام والمالك</span>
                    </a>

                    <a href="{{ route('audit.index') }}" 
                       class="flex items-center gap-3 py-2 px-3 rounded-xl transition-all text-sm font-semibold {{ request()->routeIs('audit.*') ? 'bg-amber-500 text-white shadow-md shadow-amber-500/20' : 'theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-amber-600' }}">
                        <span class="text-base shrink-0">🛡️</span>
                        <span class="truncate">سجل الرقابة والتدقيق</span>
                    </a>
                </div>
            </div>
        </nav>

        <!-- Current User Info & Mobile Theme Switcher -->
        <div class="p-3 sm:p-4 border-t theme-border flex items-center justify-between gap-2 overflow-hidden shrink-0"
             :class="sidebarCollapsed ? 'lg:flex-col lg:justify-center lg:p-2' : ''">
            <a href="{{ route('profile.show') }}" 
               class="flex items-center gap-2.5 min-w-0 hover:opacity-85 transition-opacity" 
               :class="sidebarCollapsed ? 'lg:justify-center' : ''"
               :title="sidebarCollapsed ? '{{ addslashes(auth()->user()?->name ?? 'المالك') }} (تعديل الحساب وكلمة المرور)' : 'تعديل الحساب وكلمة المرور'">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-amber-500/15 text-amber-600 dark:bg-amber-500/20 dark:text-amber-300 flex items-center justify-center font-black shrink-0 border border-amber-500/20">
                    {{ mb_substr(auth()->user()?->name ?? 'م', 0, 1) }}
                </div>
                <div class="min-w-0" x-show="!sidebarCollapsed" x-transition.opacity>
                    <p class="font-bold text-xs sm:text-sm truncate flex items-center gap-1">
                        <span>{{ auth()->user()?->name ?? 'المالك' }}</span>
                        <span class="text-[10px] text-amber-600">⚙️</span>
                    </p>
                    <p class="text-[11px] theme-text-muted truncate">{{ auth()->user()?->roles->first()?->name ?? 'مدير النظام' }}</p>
                </div>
            </a>
            
            <div class="flex items-center gap-1 shrink-0" :class="sidebarCollapsed ? 'lg:flex-col lg:gap-2 lg:mt-2' : ''">
                <a href="{{ route('profile.show') }}" title="الملف الشخصي وتغيير كلمة المرور" class="p-2 text-slate-500 hover:text-amber-600 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl text-base transition-colors">
                    👤
                </a>
                <button onclick="window.toggleDarkMode()" title="تبديل الثيم" class="p-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl text-base">
                    <span class="dark:hidden">🌙</span>
                    <span class="hidden dark:inline">☀️</span>
                </button>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" title="تسجيل الخروج" class="p-2 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/30 rounded-xl transition-colors text-base">
                        🚪
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 transition-all duration-300"
         :class="sidebarCollapsed ? 'lg:mr-20' : 'lg:mr-72'">
        
        <!-- Top Navigation Bar (Responsive & Touch Friendly) -->
        <header class="h-16 sm:h-20 theme-bg-surface border-b theme-border px-3 sm:px-6 flex items-center justify-between gap-2 sm:gap-4 sticky top-0 z-30">
            
            <div class="flex items-center gap-2 sm:gap-4 shrink-0">
                <!-- Sidebar Toggle Button (Mobile drawer / Desktop collapse) -->
                <button @click="toggleSidebar()" 
                        class="w-10 h-10 flex items-center justify-center text-slate-600 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 rounded-xl text-xl shrink-0 transition-colors cursor-pointer select-none" 
                        :title="sidebarCollapsed ? 'توسيع القائمة الجانبية' : 'طي القائمة الجانبية'">
                    ☰
                </button>

                <!-- Page Header Title -->
                <h2 class="font-extrabold text-base sm:text-xl lg:text-2xl tracking-tight hidden sm:block truncate max-w-xs">
                    {{ $header ?? 'لوحة التحكم' }}
                </h2>
            </div>

            <!-- Global Search and Quick Actions -->
            <div class="flex items-center gap-1.5 sm:gap-3 flex-1 justify-end min-w-0">
                
                <!-- Quick Global Search Livewire Component -->
                <div class="flex-1 max-w-[220px] xs:max-w-[270px] sm:max-w-xs md:max-w-sm min-w-0">
                    @livewire('global-search')
                </div>

                <!-- Quick Add Menu (+) -->
                <div class="relative shrink-0" x-data="{ open: false }">
                    <button @click="open = !open" 
                            class="bg-amber-500 hover:bg-amber-600 text-white font-bold h-10 sm:h-11 w-10 sm:w-auto px-0 sm:px-4 rounded-xl flex items-center justify-center gap-1.5 shadow-sm transition-all active:scale-95 shrink-0"
                            title="إضافة سريعة">
                        <span class="text-xl font-black leading-none">+</span>
                        <span class="hidden md:inline text-sm">إضافة سريعة</span>
                    </button>
                    <div x-show="open" 
                         @click.away="open = false" 
                         x-transition 
                         class="fixed inset-x-3 top-16 mt-2 sm:mt-2 sm:absolute sm:inset-x-auto sm:top-full sm:start-0 sm:w-56 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-2xl shadow-xl py-2 z-50 text-sm font-semibold" 
                         style="display: none;">
                        <a href="{{ route('orders.create') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-900 dark:text-white">
                            <span>📋</span> طلب / أمر شغل جديد
                        </a>
                        <a href="{{ route('treasury.expense.create') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-900 dark:text-white">
                            <span>💸</span> تسجيل مصروف فوري
                        </a>
                        <a href="{{ route('installments.collect') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-900 dark:text-white">
                            <span>💵</span> تحصيل دفعة / قسط
                        </a>
                        <a href="{{ route('customers.create') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-900 dark:text-white">
                            <span>👤</span> إضافة عميل جديد
                        </a>
                        <a href="{{ route('pos.index') }}" class="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-900 dark:text-white">
                            <span>⚡</span> بيع سريع من المعرض
                        </a>
                    </div>
                </div>

                <!-- Dark / Light Mode Toggle Button -->
                <button onclick="window.toggleDarkMode()" 
                        title="تبديل الوضع الليلي / النهاري"
                        class="w-10 h-10 sm:w-11 sm:h-11 shrink-0 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex items-center justify-center hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors text-lg text-slate-700 dark:text-slate-200">
                    <span class="dark:hidden">🌙</span>
                    <span class="hidden dark:inline">☀️</span>
                </button>

                <!-- Profile & Password Quick Button -->
                <a href="{{ route('profile.show') }}" 
                   title="الملف الشخصي وتغيير كلمة المرور"
                   class="h-10 sm:h-11 px-2.5 sm:px-3 shrink-0 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex items-center justify-center gap-1.5 hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors text-slate-700 dark:text-slate-200 text-sm font-bold">
                    <span>👤</span>
                    <span class="hidden md:inline max-w-[90px] truncate text-xs">{{ auth()->user()?->name ?? 'حسابي' }}</span>
                </a>
            </div>
        </header>

        <!-- Main Workspace View -->
        <main class="flex-1 overflow-y-auto p-3 sm:p-6 lg:p-8">
            
            <!-- Toast / Alert Messages -->
            @if(session('success'))
                <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 dark:bg-emerald-950/40 dark:border-emerald-800 dark:text-emerald-300 flex items-center gap-3 text-sm font-bold shadow-sm">
                    <span class="text-xl">✅</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 flex items-center gap-3 text-sm font-bold shadow-sm">
                    <span class="text-xl">⚠️</span>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 shadow-sm">
                    <div class="font-bold flex items-center gap-2 mb-2">
                        <span>⚠️</span> يرجى مراجعة الأخطاء التالية:
                    </div>
                    <ul class="list-disc list-inside text-sm space-y-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
            {{ $slot ?? '' }}
        </main>
    </div>

    @livewireScripts
    @stack('scripts')
</body>
</html>
