@extends('layouts.app')

@section('content')
<div class="space-y-8" x-data="{
    searchQuery: '',
    activeCategory: 'all',
    activeLifecycleStep: 1,

    // خوارزمية توحيد ومعالجة النصوص العربية والإنجليزية الذكية
    normalize(text) {
        if (!text) return '';
        return text.toString().toLowerCase()
            .replace(/[\u064B-\u065F\u0670]/g, '') // إزالة التشكيل والتنوين
            .replace(/\u0640/g, '')               // إزالة التطويل (الكشيدة)
            .replace(/[إأآاٱ]/g, 'ا')             // توحيد الألف
            .replace(/[ةه]/g, 'ه')               // توحيد التاء المربوطة والهاء
            .replace(/[يى]/g, 'ي')               // توحيد الياء والألف المقصورة
            .replace(/[ؤئ]/g, 'ء')               // توحيد الهمزات
            .replace(/[^a-z0-9\u0600-\u06FF\s]/g, ' ') // إزالة الرموز الخاصة
            .replace(/\s+/g, ' ')
            .trim();
    },

    // قاموس المرادفات والمقاصد الدلالية الموسع
    synonymsMap: {
        'انستا': ['انستاباي', 'instapay', 'خزينة', 'بنك', 'محفظة', 'حساب', 'صندوق', 'كاش', 'الكتروني', 'استقبال'],
        'انستاباي': ['انستا', 'instapay', 'خزينة', 'بنك', 'محفظة', 'حساب', 'صندوق', 'كاش', 'الكتروني'],
        'instapay': ['انستاباي', 'انستا', 'خزينة', 'بنك', 'محفظة', 'حساب', 'صندوق'],
        'بنك': ['حساب', 'خزينة', 'انستاباي', 'فيزا', 'تحويل', 'صندوق'],
        'محفظه': ['فودافون كاش', 'محفظة', 'انستاباي', 'خزينة', 'صندوق', 'كاش'],
        'فودافون': ['محفظة', 'كاش', 'خزينة', 'انستاباي', 'صندوق'],
        'خزنه': ['خزينة', 'درج', 'صندوق', 'نقدية', 'كاش', 'سيولة', 'انستاباي', 'بنك'],
        'سلفه': ['سلفة', 'سلف', 'فلوس مقدم', 'صنايعي', 'عامل', 'خصم'],
        'مرتب': ['راتب', 'رواتب', 'مسير', 'قبض', 'اجور', 'عمال', 'اسبوعي'],
        'قبض': ['راتب', 'رواتب', 'مسير', 'صرف', 'اجور', 'عمال'],
        'شغل': ['امر شغل', 'تفصيل', 'اوردر', 'طلب', 'عقد', 'عربون', 'صالون', 'غرفة'],
        'تفصيل': ['امر شغل', 'صالون', 'اوضة', 'مطبخ', 'عربون', 'مقاسات'],
        'خشب': ['مخزن', 'خامات', 'توريد', 'شراء', 'جرد', 'زان', 'ابلكاش', 'موسكي'],
        'قسط': ['اقساط', 'تحصيل', 'مديونية', 'كمبيالة', 'عميل', 'باقي'],
        'زبون': ['عميل', 'كشف حساب', 'مديونية', 'واتساب', 'باقي'],
        'مصروف': ['نثريات', 'شاي', 'مسامير', 'كهرباء', 'صيانة', 'خزينة'],
        'مكسب': ['ارباح', 'صافي', 'تكلفة', 'تقارير', 'تقرير', 'هامش'],
        'فاتوره': ['فاتورة', 'طباعة', 'ريت', 'بون', 'ايصال', 'شعار', 'a4', 'حراري'],
        'لوجو': ['اسم المعرض', 'شعار', 'هوية', 'تغيير اسم', 'اعدادات', 'ايقونة'],
        'صلاحيات': ['مستخدمين', 'موظف', 'باسورد', 'كلمة سر', 'حساب'],
        'نشاره': ['نشارة', 'مخلفات', 'شكائر', 'نقلة', 'ايراد فوري']
    },

    // توسيع استعلام البحث بمرادفاته التلقائية
    expandQuery(q) {
        const normQ = this.normalize(q);
        const tokens = normQ.split(' ').filter(t => t.length > 0);
        let expanded = [...tokens];
        tokens.forEach(tok => {
            for (const [key, syns] of Object.entries(this.synonymsMap)) {
                if (tok.includes(key) || key.includes(tok)) {
                    expanded.push(...syns.map(s => this.normalize(s)));
                }
            }
        });
        return Array.from(new Set(expanded));
    },

    // حساب درجة التطابق والصلة لأي بطاقة
    matchScore(category, title, tags, summary, steps) {
        if (this.activeCategory !== 'all' && this.activeCategory !== category) {
            return -1; // مفلتر حسب القسم
        }
        const q = this.searchQuery.trim();
        if (!q) return 100; // إظهار الكل عند خلو البحث

        const normTitle = this.normalize(title);
        const normTags = this.normalize(tags);
        const normSummary = this.normalize(summary);
        const normSteps = this.normalize(steps);
        const normFull = `${normTitle} ${normTags} ${normSummary} ${normSteps}`;

        const expandedTokens = this.expandQuery(q);
        let score = 0;

        expandedTokens.forEach(tok => {
            if (tok.length < 2) return;
            if (normTitle.includes(tok)) score += 35;
            if (normTags.includes(tok)) score += 25;
            if (normSummary.includes(tok)) score += 15;
            if (normSteps.includes(tok)) score += 10;
        });

        // فحص تقريبي للأصول المشتركة للكلمات (Prefix match)
        const rawTokens = this.normalize(q).split(' ').filter(t => t.length >= 3);
        rawTokens.forEach(tok => {
            if (normFull.includes(tok)) score += 30;
            else if (tok.length >= 4 && normFull.includes(tok.substring(0, tok.length - 1))) {
                score += 15; // خطأ إملائي طفيف في الحرف الأخير
            }
        });

        return score;
    },

    // هل البطاقة مطابقة للبحث الحالي؟
    matches(category, title, tags, summary = '', steps = '') {
        const score = this.matchScore(category, title, tags, summary, steps);
        return score > 0;
    },

    // وضع كلمة بحث مباشرة من الكبسولات السريعة
    setSearch(term) {
        this.searchQuery = term;
        this.activeCategory = 'all';
        window.scrollTo({ top: 380, behavior: 'smooth' });
    }
}">

    <!-- HERO HEADER -->
    <div class="relative overflow-hidden rounded-3xl theme-bg-surface border theme-border p-6 sm:p-8 shadow-sm">
        <div class="absolute -top-12 -left-12 w-48 h-48 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 font-bold text-xs mb-3 border border-amber-500/20">
                    <span>🧭</span>
                    <span>مرجع وخريطة تشغيل الورشة والمعرض الشاملة</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black text-primary-var tracking-tight">دليل المعلم: كيف تنفذ أي عملية في النظام؟</h1>
                <p class="theme-text-muted text-sm sm:text-base mt-2 max-w-2xl leading-relaxed">
                    مرجعك الذكي الدائم لأي سؤال يخص الورشة والمعرض؛ من إضافة حساب إنستاباي أو خزينة جديدة، لتسجيل الشغل والعربون، سلف العمال، وحساب صافي الأرباح بالقرش بنقرة زر واحدة.
                </p>
            </div>
            <div class="grid grid-cols-2 gap-2.5 sm:gap-3 w-full md:w-auto shrink-0">
                <div class="p-3.5 rounded-2xl bg-amber-500/5 dark:bg-amber-500/10 border border-amber-500/20 text-center">
                    <span class="text-xs theme-text-muted font-bold block">أوامر الشغل المسجلة</span>
                    <span class="text-xl sm:text-2xl font-black text-amber-600">{{ $ordersCount }}</span>
                </div>
                <div class="p-3.5 rounded-2xl bg-blue-500/5 dark:bg-blue-500/10 border border-blue-500/20 text-center">
                    <span class="text-xs theme-text-muted font-bold block">العملاء بالحسابات</span>
                    <span class="text-xl sm:text-2xl font-black text-blue-600">{{ $customersCount }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- WORKSHOP LIFECYCLE INTERACTIVE SIMULATOR (خريطة دورة حياة أمر الشغل) -->
    <div class="rounded-3xl theme-bg-surface border theme-border p-6 sm:p-8 space-y-6">
        <div>
            <h2 class="text-lg sm:text-xl font-black text-primary-var flex items-center gap-2">
                <span>🔄</span>
                <span>خريطة دورة العمل: من أول ما الزبون يدخل لحد ما يستلم ويكتفي</span>
            </h2>
            <p class="theme-text-muted text-xs sm:text-sm mt-1">اضغط على أي مرحلة في السلسلة لترى محاكاتها والخطوات المرتبطة بها في النظام:</p>
        </div>

        <!-- Lifecycle Steps Navigation -->
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-2.5 sm:gap-3 text-right">
            <button @click="activeLifecycleStep = 1" 
                    :class="activeLifecycleStep === 1 ? 'border-amber-500 bg-amber-500/10 text-amber-700 dark:text-amber-300 shadow-sm' : 'border theme-border theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="p-3.5 rounded-2xl border text-right transition-all">
                <span class="text-xs font-mono font-bold block opacity-60">المرحلة 1</span>
                <span class="font-extrabold text-sm sm:text-base mt-0.5 block">1. الاتفاق والعربون 🤝</span>
            </button>

            <button @click="activeLifecycleStep = 2" 
                    :class="activeLifecycleStep === 2 ? 'border-amber-500 bg-amber-500/10 text-amber-700 dark:text-amber-300 shadow-sm' : 'border theme-border theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="p-3.5 rounded-2xl border text-right transition-all">
                <span class="text-xs font-mono font-bold block opacity-60">المرحلة 2</span>
                <span class="font-extrabold text-sm sm:text-base mt-0.5 block">2. صرف الخشب والخامات 🪵</span>
            </button>

            <button @click="activeLifecycleStep = 3" 
                    :class="activeLifecycleStep === 3 ? 'border-amber-500 bg-amber-500/10 text-amber-700 dark:text-amber-300 shadow-sm' : 'border theme-border theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="p-3.5 rounded-2xl border text-right transition-all">
                <span class="text-xs font-mono font-bold block opacity-60">المرحلة 3</span>
                <span class="font-extrabold text-sm sm:text-base mt-0.5 block">3. التصنيع والورش 🪚</span>
            </button>

            <button @click="activeLifecycleStep = 4" 
                    :class="activeLifecycleStep === 4 ? 'border-amber-500 bg-amber-500/10 text-amber-700 dark:text-amber-300 shadow-sm' : 'border theme-border theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="p-3.5 rounded-2xl border text-right transition-all">
                <span class="text-xs font-mono font-bold block opacity-60">المرحلة 4</span>
                <span class="font-extrabold text-sm sm:text-base mt-0.5 block">4. الجاهزية والتسليم 🛋️</span>
            </button>

            <button @click="activeLifecycleStep = 5" 
                    :class="activeLifecycleStep === 5 ? 'border-amber-500 bg-amber-500/10 text-amber-700 dark:text-amber-300 shadow-sm' : 'border theme-border theme-text-muted hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="p-3.5 rounded-2xl border text-right transition-all col-span-2 sm:col-span-1">
                <span class="text-xs font-mono font-bold block opacity-60">المرحلة 5</span>
                <span class="font-extrabold text-sm sm:text-base mt-0.5 block">5. تقفيل الحساب والأرباح 📊</span>
            </button>
        </div>

        <!-- Step Content Detail Simulation Box -->
        <div class="p-5 sm:p-6 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border theme-border">
            <div x-show="activeLifecycleStep === 1" class="space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-black text-base text-amber-600 dark:text-amber-400">المرحلة الأولى: دخول الزبون والاتفاق على التفصيل والعربون</h3>
                        <p class="theme-text-muted text-xs sm:text-sm mt-1">الزبون دخل المعرض أو الورشة وطلب تفصيل (صالون، غرف نوم، مطبخ، سفرة).</p>
                    </div>
                    <a href="{{ route('orders.create') }}" class="btn-primary h-10 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap shadow-sm">
                        <span>انتقل لشاشة إنشاء أمر شغل ↗</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">1. بيانات العميل</span>
                        <p class="theme-text-muted">اختر العميل بالاسم أو رقم الهاتف، ولو زبون جديد يمكنك إضافته من نفس الشاشة فوراً دون الخروج منها.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">2. الاتفاق المالي</span>
                        <p class="theme-text-muted">سجل إجمالي المبلغ المتفق عليه ومبلغ العربون المستلم والصندوق (الخزنة / فودافون كاش / إنستاباي).</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">3. الفاتورة والواتساب</span>
                        <p class="theme-text-muted">النظام يخرج لك فاتورة A4 أو بون حراري 80mm ورابط إرسال تفاصيل الطلب والعربون برسالة واتساب فورية.</p>
                    </div>
                </div>
            </div>

            <div x-show="activeLifecycleStep === 2" class="space-y-4" style="display: none;">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-black text-base text-blue-600 dark:text-blue-400">المرحلة الثانية: حجز وصرف خامات الخشب والدهانات</h3>
                        <p class="theme-text-muted text-xs sm:text-sm mt-1">بمجرد بدء تصنيع الأمر، يقوم النظام بخصم الأخشاب والخامات المستخدمة من المخزن تلقائياً.</p>
                    </div>
                    <a href="{{ route('inventory.index') }}" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-10 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap shadow-xs">
                        <span>معاينة رصيد المخزن ↗</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">1. الخصم الآلي</span>
                        <p class="theme-text-muted">عند تحويل حالة الأمر إلى (قيد التنفيذ)، يتم خصم الألواح والدهانات ومسامير الإكسسوار فورياً من المخزن.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">2. أمانات الشركات</span>
                        <p class="theme-text-muted">إذا كانت الخامات خشب أمانة خاص بشركة أو عميل، يتم عزلها في قسم (أمانات خشب الشركات) دون خلطها برصيد مخزنك.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">3. نواقص المخزن</span>
                        <p class="theme-text-muted">لو الرصيد قل عن حد الطلب، لوحة التحكم تنبهك بالأحمر فوراً لتشتري من المورد قبل تعطيل الورشة.</p>
                    </div>
                </div>
            </div>

            <div x-show="activeLifecycleStep === 3" class="space-y-4" style="display: none;">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-black text-base text-purple-600 dark:text-purple-400">المرحلة الثالثة: التصنيع داخل الورشة والورش الخارجية</h3>
                        <p class="theme-text-muted text-xs sm:text-sm mt-1">متابعة شغل الصنايعية بالقطعة أو اليومية، ومقاولي الباطن (خراطة، أويمة، تنجيد، دهان).</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('workshops.index') }}" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-10 px-3.5 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap shadow-xs">
                            <span>الورش الخارجية ↗</span>
                        </a>
                        <a href="{{ route('workers.index') }}" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-10 px-3.5 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap shadow-xs">
                            <span>العمال والصنايعية ↗</span>
                        </a>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">1. الورش الخارجية</span>
                        <p class="theme-text-muted">سجل المهام المسندة للخراط أو الاستورجي، وحساب كل مهمة يُضاف تلقائياً لرصيده المستحق دون نسيان أي جنيه.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">2. سلف وشغل الصنايعية</span>
                        <p class="theme-text-muted">الصنايعي أخذ سلفة 500 جنيه؟ سجلها من ملفه، وستُخصم أوتوماتيكياً لما تيجي تعمل مسير الراتب نهاية الأسبوع.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">3. مصاريف النثريات</span>
                        <p class="theme-text-muted">مصاريف الشاي والكهرباء والمسامير السريعة تسجلها من زر (تسجيل مصروف فوري) في الخزينة لتوثيق كل قرش.</p>
                    </div>
                </div>
            </div>

            <div x-show="activeLifecycleStep === 4" class="space-y-4" style="display: none;">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-black text-base text-emerald-600 dark:text-emerald-400">المرحلة الرابعة: اكتمال التصنيع وجاهزية الأثاث والتسليم للزبون</h3>
                        <p class="theme-text-muted text-xs sm:text-sm mt-1">تحديث حالة أمر الشغل إلى (جاهز للتسليم) ثم تحصيل المتبقي نقداً أو جدولة أقساط وتسليمه.</p>
                    </div>
                    <a href="{{ route('orders.index') }}" class="btn-primary h-10 px-4 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap shadow-sm">
                        <span>أوامر الشغل لتحديث الحالة ↗</span>
                    </a>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">1. إشعار الجاهزية</span>
                        <p class="theme-text-muted">بمجرد تحويل الحالة لـ (جاهز)، يمكنك إرسال واتساب للزبون لمعاينة الأثاث والحضور للاستلام.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">2. تحصيل المتبقي</span>
                        <p class="theme-text-muted">إذا كان كاش، تضغط (تحصيل دفعة) ويضاف المبلغ لخزنتك. لو تقسيط، يكون القسط مجدولاً في قسم الأقساط.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">3. التسليم النهائي</span>
                        <p class="theme-text-muted">تحويل الحالة لـ (تم التسليم). النظام لن يسمح بالتسليم لو كان عليه باقي غير مدفوع إلا لو أكدت ذلك صراحة.</p>
                    </div>
                </div>
            </div>

            <div x-show="activeLifecycleStep === 5" class="space-y-4" style="display: none;">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="font-black text-base text-rose-600 dark:text-rose-400">المرحلة الخامسة: احتساب أرباح الأمر وتقفيل الخزنة اليومية</h3>
                        <p class="theme-text-muted text-xs sm:text-sm mt-1">معرفة مكسبك الصافي بعد حساب تكلفة الخشب والمصنعية، ومطابقة الدرج الفعلي مع السيولة.</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('reports.show', 'order_cost_profit') }}" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-10 px-3.5 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap shadow-xs">
                            <span>تقرير أرباح الأوامر ↗</span>
                        </a>
                        <a href="{{ route('treasury.index') }}" class="theme-bg-surface hover:bg-slate-100 dark:hover:bg-slate-800 text-slate-800 dark:text-slate-200 border theme-border h-10 px-3.5 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap shadow-xs">
                            <span>تقفيل الخزنة ↗</span>
                        </a>
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">1. صافي الربح الحقيقي</span>
                        <p class="theme-text-muted">التقرير يطرح (تكلفة الخشب الفعلي + أجور مقاولي الباطن + مصنعية العمال) من سعر البيع ليظهر لك المكسب الصافي بالقرش.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">2. تقفيل اليومية</span>
                        <p class="theme-text-muted">في نهاية اليوم، تفتح الخزينة وتضغط (إقفال اليومية)، وتكتب الفلوس الموجودة في الدرج ليقوم النظام بمطابقتها وتثبيت اليوم.</p>
                    </div>
                    <div class="p-3.5 rounded-xl bg-white dark:bg-slate-900 border theme-border">
                        <span class="font-black block text-slate-900 dark:text-white mb-1">3. الأمان والأرشيف</span>
                        <p class="theme-text-muted">كل الحركات تظل محفوظة ومؤرخة بالدقيقة، ولا يمكن لأحد تعديلها أو حذفها دون أن تظهر في سجل الرقابة والتدقيق.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SMART SEARCH SECTION (محرك البحث الذكي غير الحرفي) -->
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-xl font-black text-primary-var flex items-center gap-2">
                    <span>💡</span>
                    <span>عايز تعمل إيه دلوقتي؟ (دليل المهام والعمليات اليومية)</span>
                </h2>
                <p class="theme-text-muted text-xs sm:text-sm mt-0.5">
                    ابحث بأي طريقة (إنستاباي، سلفة، كاش، قبض، خشب، شاي، فاتورة...)؛ النظام سيفهم قصدك ويرشح لك الخطوات فوراً:
                </p>
            </div>
            <!-- Search Box with Fuzzy Search Input -->
            <div class="relative w-full sm:w-96 shrink-0">
                <input type="text" 
                       x-model="searchQuery" 
                       placeholder="اكتب ما تبحث عنه (مثلاً: حساب انستاباي، سلفة، قسط...)" 
                       class="w-full h-12 pr-11 pl-10 rounded-2xl border theme-border bg-white dark:bg-slate-800 text-xs sm:text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500 shadow-xs">
                <span class="absolute right-4 top-3.5 text-slate-400 text-sm pointer-events-none">🔍</span>
                <button x-show="searchQuery" 
                        @click="searchQuery = ''" 
                        class="absolute left-3.5 top-3.5 text-xs text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 font-bold bg-slate-100 dark:bg-slate-700 w-5 h-5 rounded-full flex items-center justify-center" 
                        title="مسح">✕</button>
            </div>
        </div>

        <!-- Quick Suggestions Pills (كبسولات الأسئلة الأكثر شيوعاً) -->
        <div class="flex items-center gap-2 flex-wrap text-xs">
            <span class="text-xs font-bold theme-text-muted shrink-0 flex items-center gap-1">
                <span>⚡</span>
                <span>اقتراحات شائعة:</span>
            </span>
            <button type="button" @click="setSearch('انستاباي خزينة جديدة')" class="px-3 py-1.5 rounded-xl bg-emerald-500/10 text-emerald-700 dark:text-emerald-300 border border-emerald-500/20 hover:bg-emerald-500/20 font-bold transition-colors">
                🏦 إضافة حساب إنستاباي أو خزينة
            </button>
            <button type="button" @click="setSearch('تفصيل عربون')" class="px-3 py-1.5 rounded-xl bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/20 hover:bg-amber-500/20 font-bold transition-colors">
                📋 تسجيل أمر شغل وعربون
            </button>
            <button type="button" @click="setSearch('سلفة صنايعي')" class="px-3 py-1.5 rounded-xl bg-blue-500/10 text-blue-700 dark:text-blue-300 border border-blue-500/20 hover:bg-blue-500/20 font-bold transition-colors">
                👷 صرف سلفة لعامل
            </button>
            <button type="button" @click="setSearch('مصروف شاي مسامير')" class="px-3 py-1.5 rounded-xl bg-rose-500/10 text-rose-700 dark:text-rose-300 border border-rose-500/20 hover:bg-rose-500/20 font-bold transition-colors">
                💸 تسجيل مصروف نثريات
            </button>
            <button type="button" @click="setSearch('تحصيل قسط عميل')" class="px-3 py-1.5 rounded-xl bg-purple-500/10 text-purple-700 dark:text-purple-300 border border-purple-500/20 hover:bg-purple-500/20 font-bold transition-colors">
                💳 تحصيل قسط وواتساب
            </button>
            <button type="button" @click="setSearch('صافي ربح تكلفة')" class="px-3 py-1.5 rounded-xl bg-indigo-500/10 text-indigo-700 dark:text-indigo-300 border border-indigo-500/20 hover:bg-indigo-500/20 font-bold transition-colors">
                📊 حساب صافي ربح الأوامر
            </button>
            <button type="button" @click="setSearch('تغيير اسم المعرض فاتورة')" class="px-3 py-1.5 rounded-xl bg-slate-500/10 text-slate-700 dark:text-slate-300 border border-slate-500/20 hover:bg-slate-500/20 font-bold transition-colors">
                🧾 تخصيص الفاتورة واسم المعرض
            </button>
        </div>

        <!-- Filter Category Tabs -->
        <div class="flex flex-wrap gap-2 text-xs font-bold pt-1">
            <button @click="activeCategory = 'all'" 
                    :class="activeCategory === 'all' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                🌟 كل العمليات والدليل
            </button>
            <button @click="activeCategory = 'treasury'" 
                    :class="activeCategory === 'treasury' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                💰 الخزينة والإنستاباي والمصروفات
            </button>
            <button @click="activeCategory = 'orders'" 
                    :class="activeCategory === 'orders' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                🛋️ المعرض وأوامر الشغل وPOS
            </button>
            <button @click="activeCategory = 'installments'" 
                    :class="activeCategory === 'installments' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                💳 العملاء والأقساط والتحصيل
            </button>
            <button @click="activeCategory = 'workers'" 
                    :class="activeCategory === 'workers' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                👷 العمال والصنايعية والرواتب
            </button>
            <button @click="activeCategory = 'inventory'" 
                    :class="activeCategory === 'inventory' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                🌲 المخزن وخامات الخشب والأمانات
            </button>
            <button @click="activeCategory = 'workshops'" 
                    :class="activeCategory === 'workshops' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                ⚙️ الورش ومقاولو الباطن
            </button>
            <button @click="activeCategory = 'suppliers'" 
                    :class="activeCategory === 'suppliers' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                🚚 الموردون والمشتريات
            </button>
            <button @click="activeCategory = 'reports'" 
                    :class="activeCategory === 'reports' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                📊 الأرباح والتقارير
            </button>
            <button @click="activeCategory = 'settings'" 
                    :class="activeCategory === 'settings' ? 'bg-amber-500 text-white shadow-sm' : 'theme-bg-surface theme-text-muted border theme-border hover:bg-slate-100 dark:hover:bg-slate-800'"
                    class="px-3.5 py-2 rounded-xl transition-all">
                ⚙️ الإعدادات والهوية والأمان
            </button>
        </div>
    </div>

    <!-- TASK CARDS GRID (دليل كافة عمليات النظام) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">

        <!-- 1. إضافة حساب إنستاباي أو خزينة أو بنك جديد (سؤال المستخدم الأساسي) -->
        <div x-show="matches('treasury', 'إضافة حساب إنستاباي خزينة جديدة بنك محفظة فودافون كاش استقبال فلوس', 'انستاباي instapay بنك مصر محفظة فودافون كاش خزنة جديدة صناديق نقدية استقبال فلوس حساب بنكي بطاقة ميزا تحويل استقبال دفع اضافة حساب اضافة خزينة', 'عايز أضيف حساب إنستاباي أو بنك أو محفظة إلكترونية أو خزينة جديدة أستقبل عليها فلوس', 'إعدادات النظام إدارة القوائم المنسدلة صناديق وخزائن النقدية كتابة اسم الحساب إضافة')"
             class="theme-bg-surface border-2 border-emerald-500/40 hover:border-emerald-500 rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs transition-all relative overflow-hidden">
            <div class="absolute top-0 right-0 bg-emerald-600 text-white text-[10px] font-black px-3 py-1 rounded-bl-xl">جديد ومميز</div>
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-emerald-500/10 text-emerald-600 text-lg font-black">🏦</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">الخزائن والحسابات</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أضيف حساب إنستاباي أو خزينة جديدة أستقبل عليها فلوس؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    إضافة حساب إنستاباي (InstaPay) أو محفظة فودافون كاش أو حساب بنكي كخزينة مستقلة يُرحل إليها الإيراد فوراً.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-emerald-600 dark:text-emerald-400">الخطوات خطوة بخطوة:</div>
                    <p>1. ادخل على <strong>إعدادات النظام والمالك</strong> من القائمة الجانبية.</p>
                    <p>2. اضغط على تبويب <strong>📑 إدارة القوائم المنسدلة</strong>.</p>
                    <p>3. انزل لقسم <strong>🏦 صناديق وخزائن النقدية</strong>.</p>
                    <p>4. اكتب اسم الحساب (مثال: <em>حساب إنستاباي</em> أو <em>محفظة فودافون كاش</em>) واضغط <strong>+ إضافة</strong>.</p>
                    <p>5. ستجده ظهر فوراً في الخزينة، وفي خيارات استلام الفلوس في (المعرض POS، الأقساط، وأوامر الشغل).</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('settings.index') }}?tab=lists" class="w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white shadow-sm transition-all">
                    <span>انتقل لشاشة إضافة الخزائن والحسابات ↗</span>
                </a>
            </div>
        </div>

        <!-- 2. تحويل فلوس بين الخزائن (مثلاً من درج الكاش إلى حساب إنستاباي) -->
        <div x-show="matches('treasury', 'تحويل صناديق بين الخزائن كاش انستاباي بنك درج', 'تحويل صناديق نقل فلوس من خزينة لاخرى انستاباي بنك درج كاش ترحيل سيولة تحويل بنكي', 'عايز أحول فلوس من درج الكاش إلى حساب إنستاباي أو البنك والعكس', 'الخزينة والمصروفات تحويل صناديق الصندوق المحول منه المحول إليه المبلغ حفظ')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-blue-500/10 text-blue-600 text-lg font-black">🔄</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">الخزينة والسيولة</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أحول فلوس بين الخزائن (من كاش لإنستاباي أو العكس)؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    نقل سيولة نقدية بين درج الكاش وحساب البنك أو إنستاباي وتوثيقها بحركة رسمية.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-blue-600 dark:text-blue-400">الخطوات:</div>
                    <p>1. ادخل على <strong>الخزينة والمصروفات</strong>.</p>
                    <p>2. اضغط على زر <strong>تحويل صناديق</strong> بالأعلى.</p>
                    <p>3. اختر الخزينة المحول منها والخزينة المحول إليها واكتب المبلغ.</p>
                    <p>4. اضغط تأكيد؛ يُخصم المبلغ من الأولى ويُضاف فوراً للثانية بدقة تامة.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('treasury.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح الخزينة لإجراء تحويل صناديق ↗</span>
                </a>
            </div>
        </div>

        <!-- 3. تسجيل أمر شغل تفصيل جديد -->
        <div x-show="matches('orders', 'تسجيل أمر شغل جديد تفصيل للزبون عربون طلب', 'طلب تفصيل صالون غرف نوم عربون فاتورة امر شغل عقد مقاسات لون اوردر تصنيع', 'عايز أسجل أمر شغل جديد (تفصيل أثاث) واستلام عربون', 'أوامر الشغل إنشاء أمر شغل بيانات العميل المقاسات والسعر العربون الخزينة المستلمة')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-amber-500/10 text-amber-600 text-lg font-black">📋</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">المعرض والبيع</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أسجل أمر شغل جديد (تفصيل أثاث)؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    لما الزبون يتفق على تفصيل غرف نوم، صالون، أو مطبخ ويدفع عربون.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-amber-600 dark:text-amber-400">الخطوات:</div>
                    <p>1. ادخل على <strong>أوامر الشغل</strong> واضغط <strong>+ إنشاء أمر شغل</strong>.</p>
                    <p>2. اختر العميل (أو اكتب اسمه ورقم هاتفه لو عميل جديد لإضافته فوراً).</p>
                    <p>3. اكتب البند والمقاسات، والسعر المتفق عليه، ومبلغ العربون.</p>
                    <p>4. حدد الصندوق المستلم للعربون (الدرج، إنستاباي، فودافون كاش) واضغط حفظ.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('orders.create') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح شاشة إنشاء أمر شغل ↗</span>
                </a>
            </div>
        </div>

        <!-- 4. بيع سريع من المعرض (POS) -->
        <div x-show="matches('orders', 'بيع فوري من المعرض سريع كاش pos نقطة بيع', 'pos بيع سريع كاش معرض جاهز ترابيزة كرسي ركنة شاشة كاشير ايصال فوري', 'عايز أبيع قطعة جاهزة في المعرض فوراً (كاش / بيع سريع)', 'نقطة بيع المعرض POS اختيار الصنف الجاهز تحديد الخزينة إتمام البيع الفوري')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-orange-500/10 text-orange-600 text-lg font-black">⚡</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">بيع فوري</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أبيع قطعة جاهزة في المعرض فوراً (كاش)؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    زبون اشترى ترابيزة، كرسي، أو ركنة جاهزة من المعرض ودفع الفلوس فوراً.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-orange-600 dark:text-orange-400">الخطوات:</div>
                    <p>1. ادخل على <strong>نقطة بيع المعرض (POS)</strong>.</p>
                    <p>2. اختر الصنف الجاهز، واكتب اسم الزبون (أو اتركه عميل نقدي).</p>
                    <p>3. حدد الخزنة التي استلمت النقدية أو الحساب واضغط <strong>إتمام البيع الفوري</strong>.</p>
                    <p>4. يُخصم الصنف من المخزن وتدخل الفلوس الخزينة في ثانية واحدة.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('pos.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح نقطة بيع المعرض السريعة ↗</span>
                </a>
            </div>
        </div>

        <!-- 5. تسجيل مصروف فوري ونثريات -->
        <div x-show="matches('treasury', 'تسجيل مصروف فوري شاي مسامير نثريات كهرباء إيجار صيانة بنزين', 'مصروف نثريات شاي غداء كهرباء صيانة بنزين فوري سحب مصاريف انتقالات', 'عايز أسجل مصروف نثريات (شاي، مسامير، كهرباء، صيانة)', 'الخزينة والمصروفات زر تسجيل مصروف فوري تحديد البند والمبلغ والصندوق المنصرف منه')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-rose-500/10 text-rose-600 text-lg font-black">💸</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">الخزينة والمصروفات</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أسجل مصروف نثريات (شاي، مسامير، كهرباء)؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    خرجت فلوس من درج الورشة لمصروفات يومية وتريد توثيقها بالقرش.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-rose-600 dark:text-rose-400">الخطوات:</div>
                    <p>1. ادخل على <strong>الخزينة والمصروفات</strong>.</p>
                    <p>2. اضغط على زر <strong>تسجيل مصروف فوري</strong> باللون الأحمر.</p>
                    <p>3. اكتب المبلغ، بند المصروف (شاي وضيافة، صيانة، نثريات)، والصندوق.</p>
                    <p>4. اضغط حفظ، سيتم خصم المبلغ فوراً من رصيد الخزينة وتوثيقه.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('treasury.expense.create') }}" class="w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 bg-rose-600 hover:bg-rose-700 text-white shadow-sm transition-all">
                    <span>تسجيل مصروف فوري الآن ↗</span>
                </a>
            </div>
        </div>

        <!-- 6. صرف سلفة لعامل أو صنايعي -->
        <div x-show="matches('workers', 'صرف سلفة لعامل صنايعي أسطى خصم راتب سلف مقدم', 'سلفة عامل صنايعي أسطى فلوس مقدم قبض مرتب خصم سلف استقطاع', 'الصنايعي طلب سلفة 500 جنيه.. أسجلها إزاي وأخصمها من الراتب؟', 'العمال ومسير الرواتب فتح ملف العامل زر صرف سلفة المبلغ والخزينة حفظ')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-amber-500/10 text-amber-600 text-lg font-black">👷</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">العمال والصنايعية</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">الصنايعي طلب سلفة 500 جنيه.. أسجلها إزاي؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    عامل طلب سلفة من الحساب وتريد أن تُخصم تلقائياً عند صرف الرواتب.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-amber-600 dark:text-amber-400">الخطوات:</div>
                    <p>1. ادخل على <strong>العمال ومسير الرواتب</strong> وافتح ملف العامل.</p>
                    <p>2. اضغط على زر <strong>صرف سلفة</strong> بالأعلى.</p>
                    <p>3. اكتب المبلغ والخزنة التي خرجت منها السلفة واضغط حفظ.</p>
                    <p>4. تخرج الفلوس من الخزينة وتتثبت على العامل لتُخصم من أول مسير راتب.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('workers.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح قائمة العمال لصرف سلفة ↗</span>
                </a>
            </div>
        </div>

        <!-- 7. تحصيل قسط من عميل -->
        <div x-show="matches('installments', 'تحصيل قسط عميل دفعات شهري كمبيالة مديونية وصل استلام', 'قسط قسط شهري تحصيل زبون عميل دفعات مديونية وصل ايصال واتساب متبقي', 'عميل جاء يدفع قسط الشهر أو دفعة متبقية.. أحصله إزاي؟', 'الأقساط والتحصيل تحصيل قسط جديد كتابة المبلغ وتحديد الخزينة إصدار إيصال')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-emerald-500/10 text-emerald-600 text-lg font-black">💳</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">الأقساط والتحصيل</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عميل جاء يدفع قسط الشهر.. أحصله إزاي؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    تحصيل دفعة أو قسط شهري مستحق، مع تحديث رصيد العميل وإيداع المبلغ بالخزنة.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-emerald-600 dark:text-emerald-400">الخطوات:</div>
                    <p>1. ادخل على <strong>الأقساط والتحصيل</strong>.</p>
                    <p>2. اضغط زر <strong>تحصيل دفعة / قسط جديد</strong> أو سدد القسط مباشرة من الجدول.</p>
                    <p>3. اكتب المبلغ المستلم، واختر الصندوق المسلم له النقدية (الدرج أو إنستاباي).</p>
                    <p>4. النظام يُقلل المديونية على الزبون ويصدر إيصال استلام موثق.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('installments.collect') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>تحصيل قسط أو دفعة الآن ↗</span>
                </a>
            </div>
        </div>

        <!-- 8. إسناد شغل لورشة خارجية (مقاول باطن) -->
        <div x-show="matches('workshops', 'إسناد مهمة خدمة ورشة خارجية خراط منجد دهان استورجي مقاول باطن', 'خراط منجد دهان استورجي أويمجي ورشة باطن خدمة تكلفة مصنعية خارجية سداد مستحقات', 'بعت شغل لخراط أو منجد أو دهان وعايز أثبته وأحسب تكلفته؟', 'الورش الخارجية فتح الورشة زر إسناد مهمة اختيار أمر الشغل والتكلفة')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-blue-500/10 text-blue-600 text-lg font-black">⚙️</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">الورش الخارجية</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">بعت شغل لخراط أو منجد أو دهان وعايز أثبته؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    تسجيل خدمات مقاولي الباطن وربطها بأمر الشغل ومتابعة حساب الورشة بدقة.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-blue-600 dark:text-blue-400">الخطوات:</div>
                    <p>1. ادخل على <strong>الورش الخارجية (الباطن)</strong> وافتح ملف الورشة.</p>
                    <p>2. اضغط على زر <strong>إسناد مهمة للورشة</strong>.</p>
                    <p>3. اكتب اسم الخدمة (خرط رجول، دهان دوكو، تنجيد)، التكلفة، ورقم أمر الشغل.</p>
                    <p>4. تُضاف القيمة لمستحقات الورشة الخارجية وتدخل في تكلفة أمر الشغل.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('workshops.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح شاشة الورش الخارجية ↗</span>
                </a>
            </div>
        </div>

        <!-- 9. شراء خامات وخشب من مورد -->
        <div x-show="matches('suppliers', 'شراء خامات خشب من مورد فاتورة توريد مشتريات زان موسكي أبلكاش', 'مورد خشب أبلكاش زان موسكي دهانات شراء فاتورة توريد موردين مشتريات سداد مورد كشف حساب', 'جالي خشب أو خامات من المورد.. أسجل الفاتورة إزاي؟', 'الموردون والمشتريات فتح ملف المورد زر فاتورة مشتريات إدخال الأصناف والأسعار')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-teal-500/10 text-teal-600 text-lg font-black">🚚</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">الموردون والمشتريات</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">جالي خشب أو خامات من المورد.. أسجلها إزاي؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    تسجيل فاتورة توريد خامات (خشب زان، أبلكاش، دهانات، مفصلات) وزيادة المخزن.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-teal-600 dark:text-teal-400">الخطوات:</div>
                    <p>1. ادخل على <strong>الموردون والمشتريات</strong> وافتح المورد.</p>
                    <p>2. اضغط زر <strong>فاتورة مشتريات (توريد خامات)</strong>.</p>
                    <p>3. اختر الأصناف والكميات والأسعار والمبلغ المدفوع (إن وجد).</p>
                    <p>4. يزيد رصيد المخزن فورياً وتُثبت المديونية في كشف حساب المورد.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('suppliers.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح شاشة الموردين ↗</span>
                </a>
            </div>
        </div>

        <!-- 10. جرد المخزن الدوري -->
        <div x-show="matches('inventory', 'جرد المخزن الدوري تسوية عجز زيادة عد الخامات حصر', 'جرد مخزن خامات خشب أخشاب دهانات عجز زيادة تسوية جردية رصيد فعلي دفاتري', 'عايز أعمل جرد لمخزن الورشة وأسجل الفروقات والعجز؟', 'المخزن والأصناف جرد المخزن الدوري كتابة الرصيد الفعلي اعتماد الجرد')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-purple-500/10 text-purple-600 text-lg font-black">📦</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">المخزن والخامات</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أعمل جرد لمخزن الورشة وأسجل الفروقات؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    عد الخامات الفعلية في الورشة ومطابقتها مع مسجل السيستم وتسوية العجز أو الزيادة.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-purple-600 dark:text-purple-400">الخطوات:</div>
                    <p>1. ادخل على <strong>المخزن والأصناف</strong> واضغط <strong>جرد المخزن الدوري</strong>.</p>
                    <p>2. يعرض لك النظام الرصيد الدفتري الحالي لكل صنف.</p>
                    <p>3. اكتب الرصيد الفعلي الذي عديته بيدك في الورشة.</p>
                    <p>4. اضغط اعتماد الجرد؛ يحسب النظام الفارق ويثبت الرصيد الحقيقي فوراً.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('inventory.stocktake') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح شاشة جرد المخزن ↗</span>
                </a>
            </div>
        </div>

        <!-- 11. إقفال اليومية ومطابقة الخزينة -->
        <div x-show="matches('treasury', 'إقفال اليومية تقفيل درج الخزنة السيولة كاش جرد النقدية', 'تقفيل إقفال اليومية درج نقدية جرد الخزنة مطابقة النقدية عجز زيادة تقفيل اليوم', 'خلصت يوم الشغل وعايز أقفل الدرج وأعرف معايا كام؟', 'الخزينة والمصروفات إقفال اليومية كتابة النقدية الفعلية مطابقة الحساب')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-slate-500/10 text-slate-600 dark:text-slate-300 text-lg font-black">🔒</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">تقفيل اليومية</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">خلصت يوم الشغل وعايز أقفل الدرج وأعرف معايا كام؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    مطابقة النقدية الموجودة في الدرج مع الحركات المسجلة في النظام وإغلاق اليومية.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-slate-600 dark:text-slate-400">الخطوات:</div>
                    <p>1. ادخل على <strong>الخزينة والمصروفات</strong>.</p>
                    <p>2. اضغط على زر <strong>إقفال اليومية</strong>.</p>
                    <p>3. اكتب المبلغ الفعلي الموجود في الدرج نقداً.</p>
                    <p>4. النظام يخبرك إن كان الحساب مطابقاً أو يوجد عجز / زيادة ويحفظ تقرير اليومية.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('treasury.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح الخزينة لتقفيل اليومية ↗</span>
                </a>
            </div>
        </div>

        <!-- 12. كشف حساب العميل والواتساب -->
        <div x-show="matches('installments', 'كشف حساب العميل مديونية واتساب طباعة زبون دافع كام', 'عميل كشف حساب مديونية باقي فلوس واتساب فاتورة رصيد عميل تنبيه واتساب', 'زبون بيسأل: أنا دافع كام وباقي عليا كام؟', 'العملاء والحسابات فتح ملف العميل معاينة الرصيد طباعة الكشف إرسال واتساب')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-indigo-500/10 text-indigo-600 text-lg font-black">📑</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">العملاء والحسابات</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">زبون بيسأل: أنا دافع كام وباقي عليا كام؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    إخراج كشف حساب زمني تفصيلي للعميل يشمل كل دفعة وتاريخها وأمر الشغل الخاص بها.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-indigo-600 dark:text-indigo-400">الخطوات:</div>
                    <p>1. ابحث عن اسم العميل في شريط البحث العلوي أو من <strong>العملاء والحسابات</strong>.</p>
                    <p>2. اضغط على اسم العميل لفتح ملفه وكشف حسابه التفصيلي.</p>
                    <p>3. ترى رصيده اللحظي (عليه / له / خالص) وجدول كل الحركات السابقة.</p>
                    <p>4. يمكنك طباعة الكشف أو إرسال تنبيه بالواتساب المباشر بنقرة زر.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('customers.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح قائمة العملاء وكشوف الحساب ↗</span>
                </a>
            </div>
        </div>

        <!-- 13. مسير رواتب العمال وصرف الرواتب -->
        <div x-show="matches('workers', 'مسيرات الرواتب صرف قبض أسبوعي شهري خصم سلف أجور صنايعية', 'رواتب قبض مسير سلف حضور غياب عمال أجور صرف الراتب نهاية الاسبوع يوم الخميس', 'يوم الخميس جه وعايز أقبّض العمال وأخصم السلف تلقائياً؟', 'العمال ومسير الرواتب مسيرات الرواتب إنشاء مسير راتب اعتماد وصرف من الخزينة')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-emerald-500/10 text-emerald-600 text-lg font-black">💰</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">الرواتب والأجور</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">يوم الخميس جه وعايز أقبّض العمال وأخصم السلف؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    احتساب الرواتب التلقائي، وخصم السلف المعلقة وإضافة شغل القطعة بضغطة واحدة.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-emerald-600 dark:text-emerald-400">الخطوات:</div>
                    <p>1. ادخل على <strong>العمال ومسير الرواتب</strong> واضغط <strong>مسيرات الرواتب</strong>.</p>
                    <p>2. اضغط <strong>إنشاء مسير راتب جديد</strong> وحدد الفترة (أسبوع / شهر).</p>
                    <p>3. النظام يجمع أجر الأيام + شغل القطعة - السلف المسحوبة ويخرج صافي القبض.</p>
                    <p>4. اضغط صرف؛ تخرج الفلوس من الخزينة وتتحول السلف إلى مسددة تلقائياً.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('workers.payrolls.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح شاشة مسيرات الرواتب ↗</span>
                </a>
            </div>
        </div>

        <!-- 14. بيع النشارة -->
        <div x-show="matches('treasury', 'بيع النشارة دخل إضافي شيكارة نقلة مخلفات خشب إيراد فوري', 'نشارة بيع نشارة مخلفات خشب شيكارة نقلة ايراد اضافي نقدية خزينة', 'بعت شيكائر أو نقلة نشارة خشب.. أسجلها فين؟', 'مبيعات النشارة تسجيل بيع نشارة الكمية وسعر البيع وتحديد الخزينة المستلمة')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-amber-600/10 text-amber-700 text-lg font-black">🍂</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">مبيعات الورشة</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">بعت شيكائر أو نقلة نشارة خشب.. أسجلها فين؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    توثيق إيرادات مبيعات النشارة ومخلفات الورشة كإيراد يدخل الخزينة فوراً.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-amber-700 dark:text-amber-400">الخطوات:</div>
                    <p>1. ادخل على قسم <strong>مبيعات النشارة</strong> في القائمة الجانبية.</p>
                    <p>2. حدد نوع المبيعة (شكائر / نقلة)، والكمية، وسعر البيع، والمشتري.</p>
                    <p>3. اختر الخزنة المستلمة للنقدية واضغط تسجيل البيع.</p>
                    <p>4. تُسجل كحركة إيراد رسمية وتزيد رصيد الخزينة بالكامل.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('sawdust.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح شاشة مبيعات النشارة ↗</span>
                </a>
            </div>
        </div>

        <!-- 15. أمانات خشب الشركات والعملاء -->
        <div x-show="matches('inventory', 'أمانات خشب الشركات عملاء عهدة تشغيل خشب وارد للتشغيل', 'امانات خشب شركات عميل عهدة تشغيل استلام خشب رد خشب مخزن عزل ارصدة', 'شركة أو عميل جاب خشب أصنعه عنده (أمانة).. أحفظه إزاي دون خلطه بمخزني؟', 'أمانات خشب الشركات استلام خشب أمانة تحديد الشركة والكميات صرف للتشغيل')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-amber-500/10 text-amber-600 text-lg font-black">🛡️</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">الأمانات</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عميل أو شركة سلمتني خشب أمانة للتشغيل.. أسجله إزاي؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    عزل خامات وأخشاب العملاء في قسم مخصص للأمانات لضمان عدم خلطها بمخزنك الخاص.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-amber-600 dark:text-amber-400">الخطوات:</div>
                    <p>1. ادخل على قسم <strong>أمانات خشب الشركات</strong>.</p>
                    <p>2. اضغط زر <strong>استلام خشب أمانة</strong>.</p>
                    <p>3. اكتب اسم العميل أو الشركة، الأصناف، والكميات الواردة.</p>
                    <p>4. تُحفظ كعهدة أمانة مستقلة، وتُصرف لأوامر التشغيل الخاصة به فقط.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('custody.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح شاشة أمانات الخشب ↗</span>
                </a>
            </div>
        </div>

        <!-- 16. حساب صافي أرباح أمر الشغل والتكلفة الفعلية -->
        <div x-show="matches('reports', 'صافي أرباح أمر الشغل تكلفة الخشب مصنعيات ورش مكسب حقيقي', 'ارباح مكسب صافي تكلفة امر شغل خشب مصنعية باطن تقارير مالية هامش ربح', 'عايز أعرف كسبت كام بالظبط في أمر الشغل بعد كل المصاريف؟', 'التقارير تقرير تكلفة وأرباح الأوامر مقارنة سعر البيع مع التكلفة وصافي المكسب')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-indigo-500/10 text-indigo-600 text-lg font-black">📊</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">تقارير الأرباح</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أعرف كسبت كام بالظبط في أمر الشغل؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    حساب صافي المكسب الحقيقي بطرح تكلفة الخشب والمصنعيات والورش الخارجية من سعر البيع.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-indigo-600 dark:text-indigo-400">الخطوات:</div>
                    <p>1. ادخل على <strong>مركز التقارير</strong> في القائمة الجانبية.</p>
                    <p>2. افتح تقرير <strong>تكلفة وأرباح أوامر الشغل</strong>.</p>
                    <p>3. يعرض لك النظام: (سعر البيع) - (الخشب) - (الورش) - (الصنايعية).</p>
                    <p>4. ترى صافي ربحك الحقيقي ونسبة الربحية لكل أمر شغل بنقرة واحدة.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('reports.show', 'order_cost_profit') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح تقرير أرباح وتكاليف الأوامر ↗</span>
                </a>
            </div>
        </div>

        <!-- 17. تخصيص اسم المعرض واللوجو والفواتير -->
        <div x-show="matches('settings', 'تخصيص اسم المعرض الورشة اللوجو الفواتير الشعار التليفون واتساب', 'تغيير اسم اعدادات هوية ترويسة فاتورة تليفون واتساب لوجو ايقونة طباعة شروط استرجاع ضريبة', 'عايز أغير اسم المعرض، الشعار، أو أرقام التليفونات في الفاتورة؟', 'إعدادات النظام تبويب الهوية والمعرض كتابة الاسم والهواتف وشروط الفاتورة حفظ')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-amber-500/10 text-amber-600 text-lg font-black">🏢</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">الهوية والفواتير</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أغير اسم المعرض أو أرقام التليفون في الفاتورة؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    تعديل البيانات التجارية والهوية التي تظهر في ترويسة الفواتير والواتساب والتقارير.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-amber-600 dark:text-amber-400">الخطوات:</div>
                    <p>1. ادخل على <strong>إعدادات النظام والمالك</strong>.</p>
                    <p>2. في تبويب <strong>🏢 الهوية والمعرض</strong>: اكتب الاسم التجاري والأيقونة.</p>
                    <p>3. في تبويب <strong>📞 الهواتف وواتساب</strong>: اكتب أرقام التواصل وروابط الواتساب.</p>
                    <p>4. في تبويب <strong>🧾 طباعة الفواتير</strong>: اكتب شروط الضمان وتذييل الفاتورة.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('settings.index') }}?tab=branding" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح إعدادات الهوية والفواتير ↗</span>
                </a>
            </div>
        </div>

        <!-- 18. تغيير ألوان الثيم والوضع الليلي Dark Mode -->
        <div x-show="matches('settings', 'ألوان الثيم الوضع الليلي داكن فاتح تغيير الألوان شكل الشاشة', 'الوان ثيم مظهر وضع ليلي dark mode تصميم تخصيص الواجهة الوان المعرض معاينة حية', 'عايز أغير ألوان شاشات النظام أو أشغل الوضع الليلي المريح للعين؟', 'إعدادات النظام تبويب ألوان الثيم اختيار الألوان معاينة حية حفظ الألوان زر الوضع الليلي')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-purple-500/10 text-purple-600 text-lg font-black">🎨</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">المظهر والألوان</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أغير ألوان النظام أو أفعّل الوضع الليلي؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    تخصيص ألوان الأزرار والخلفيات بما يناسب ذوقك وتفعيل الوضع الليلي أو النهاري.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-purple-600 dark:text-purple-400">الخطوات:</div>
                    <p>1. للوضع الليلي/النهاري: اضغط على أيقونة الشمس/القمر في أعلى شريط النظام.</p>
                    <p>2. لتغيير ألوان الثيم: ادخل على <strong>إعدادات النظام</strong> ثم تبويب <strong>🎨 ألوان الثيم</strong>.</p>
                    <p>3. اختر اللون الرئيسي ولون الأزرار مع إمكانية المعاينة الحية فوراً.</p>
                    <p>4. اضغط حفظ؛ أو اضغط (استعادة الألوان الافتراضية) للعودة للشكل الأصلي.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('settings.index') }}?tab=colors" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح إعدادات الألوان والثيم ↗</span>
                </a>
            </div>
        </div>

        <!-- 19. إدارة المستخدمين وتغيير كلمة المرور -->
        <div x-show="matches('settings', 'المستخدمون الموظفون الصلاحيات تغيير كلمة المرور باسورد حسابي', 'مستخدمين موظفين صلاحيات ادمن مدير كاشير باسورد كلمة سر حسابي تأمين', 'عايز أضيف موظف جديد أو أغير كلمة المرور (الباسورد)؟', 'إعدادات النظام تبويب المستخدمين إضافة مستخدم وتحديد الدور تبويب حسابي لتغيير كلمة المرور')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-rose-500/10 text-rose-600 text-lg font-black">🔐</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">المستخدمون والأمان</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أضيف موظف بصلاحيات أو أغير كلمة المرور؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    إدارة حسابات مستخدمي النظام وتحديد صلاحيات كل موظف وحماية بياناتك بكلمة مرور قوية.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-rose-600 dark:text-rose-400">الخطوات:</div>
                    <p>1. لإضافة مستخدم: ادخل على <strong>إعدادات النظام</strong> -> تبويب <strong>👤 المستخدمون والأدوار</strong>.</p>
                    <p>2. اكتب بيانات الموظف ودوره (مدير، كاشير، مسؤول مخزن).</p>
                    <p>3. لتغيير كلمة المرور الخاصة بك: ادخل على تبويب <strong>🔐 حسابي وكلمة المرور</strong>.</p>
                    <p>4. اكتب كلمة المرور الجديدة واضغط حفظ التعديلات.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('settings.index') }}?tab=users" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح إدارة المستخدمين والصلاحيات ↗</span>
                </a>
            </div>
        </div>

        <!-- 20. سجل الرقابة والتدقيق (Audit Log) -->
        <div x-show="matches('settings', 'سجل الرقابة والتدقيق audit log مين مسح مين عدل كشف التلاعب', 'رقابة تدقيق audit log مراقبة موظفين من حذف من عدل تاريخ وقت تتبع الحركات أمان', 'عايز أعرف مين الموظف اللي مسح أو عدل حركة وتاريخها؟', 'سجل الرقابة والتدقيق تصفية الحركات حسب الموظف أو القسم فحص القيم القديمة والجديدة')"
             class="theme-bg-surface border theme-border rounded-3xl p-5 sm:p-6 flex flex-col justify-between shadow-xs hover:border-amber-500/50 transition-all">
            <div class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="p-2.5 rounded-2xl bg-cyan-500/10 text-cyan-600 text-lg font-black">🕵️</span>
                    <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-slate-100 dark:bg-slate-800 theme-text-muted">الرقابة والشفافية</span>
                </div>
                <h3 class="font-black text-base text-slate-900 dark:text-white">عايز أعرف مين مسح أو عدل أي حاجة في النظام؟</h3>
                <p class="text-xs theme-text-muted leading-relaxed">
                    تتبع كامل لكل عملية حذف، تعديل، أو إضافة مع اسم الموظف والتاريخ والتفاصيل السابقة.
                </p>
                <div class="border-t theme-border pt-3 space-y-1.5 text-xs text-slate-700 dark:text-slate-300">
                    <div class="font-bold text-[11px] text-cyan-600 dark:text-cyan-400">الخطوات:</div>
                    <p>1. ادخل على <strong>سجل الرقابة والتدقيق</strong> في القائمة الجانبية.</p>
                    <p>2. ترى جدولاً موثقاً بالدقيقة: نوع العملية، المستخدم، والقسم المعني.</p>
                    <p>3. يمكنك تصفية السجل بحسب موظف معين أو تاريخ معين أو قسم معين.</p>
                    <p>4. كل الحركات محمية ومؤرشفة ولا يمكن مسح سجل التدقيق نهائياً.</p>
                </div>
            </div>
            <div class="pt-4 mt-4 border-t theme-border flex items-center justify-between">
                <a href="{{ route('audit.index') }}" class="btn-primary w-full py-2.5 rounded-xl font-bold text-xs text-center flex items-center justify-center gap-2 shadow-sm">
                    <span>افتح سجل الرقابة والتدقيق ↗</span>
                </a>
            </div>
        </div>

    </div>

    <!-- QUICK FAQ & SAFETY GUARDS (نصائح المعلم وحلول الطوارئ) -->
    <div class="rounded-3xl theme-bg-surface border theme-border p-6 sm:p-8 space-y-4">
        <h2 class="text-lg sm:text-xl font-black text-primary-var flex items-center gap-2">
            <span>🛡️</span>
            <span>أسئلة شائعة وتطمين لصاحب الورشة: النظام بيحميك إزاي؟</span>
        </h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs sm:text-sm">
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border theme-border space-y-1.5">
                <h4 class="font-black text-slate-900 dark:text-white flex items-center gap-1.5">
                    <span>❓</span>
                    <span>س: لو دوست على زرار الحفظ مرتين بالغلط؟</span>
                </h4>
                <p class="theme-text-muted leading-relaxed">
                    النظام مزود بدرع حماية ذكي؛ بمجرد أول ضغطة يتم تعطيل الزر فوراً وتحويله لوضع "جاري الحفظ"، كما يوجد قفل في السيرفر يمنع تكرار أي إرسال خلال ثانيتين، فلن تتكرر السلفة أو الدفعة نهائياً.
                </p>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border theme-border space-y-1.5">
                <h4 class="font-black text-slate-900 dark:text-white flex items-center gap-1.5">
                    <span>❓</span>
                    <span>س: كيف أستقبل فلوس على إنستاباي أو محفظة في المعرض؟</span>
                </h4>
                <p class="theme-text-muted leading-relaxed">
                    أضف حساب إنستاباي لمرة واحدة من (إعدادات النظام -> القوائم المنسدلة -> صناديق وخزائن النقدية)، وعند تحصيل أي دفعة في المعرض POS أو الأقساط اختر الخزينة (حساب إنستاباي) وطريقة الدفع (محفظة إلكترونية/إنستاباي) لتسجيلها فوراً.
                </p>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border theme-border space-y-1.5">
                <h4 class="font-black text-slate-900 dark:text-white flex items-center gap-1.5">
                    <span>❓</span>
                    <span>س: هل يمكنني استخدام النظام من الموبايل وأنا في الورشة؟</span>
                </h4>
                <p class="theme-text-muted leading-relaxed">
                    نعم 100%! كل شاشات النظام صُممت لتتوافق تماماً مع شاشات الهواتف المحمولة والتابلت، مع دعم كامل للوضع الليلي المريح للعين في الورشة ومربعات سهلة اللمس.
                </p>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border theme-border space-y-1.5">
                <h4 class="font-black text-slate-900 dark:text-white flex items-center gap-1.5">
                    <span>❓</span>
                    <span>س: لو موظف مسح أو عدل حاجة.. هل هعرف؟</span>
                </h4>
                <p class="theme-text-muted leading-relaxed">
                    نعم؛ يحتوي النظام على <strong>سجل الرقابة والتدقيق (Audit Log)</strong> يوثق اسم الموظف والتاريخ والوقت والتفاصيل القديمة والجديدة لأي عملية حذف أو تعديل أو إضافة في النظام.
                </p>
            </div>
        </div>
    </div>

</div>
@endsection
