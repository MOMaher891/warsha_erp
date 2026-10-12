# نظام إدارة معرض الأثاث وورشة النجارة — Warsha-ERP
> **Furniture Showroom & Carpentry Workshop Management System**
> مبني بالكامل باستخدام Laravel 12، Livewire 3، Alpine.js، و Tailwind CSS بتصميم عربي RTL متكامل وداعم للعمل في الشبكات الداخلية (Offline-friendly).

---

## 🌟 نظرة عامة على النظام (System Overview)

نظام **Warsha-ERP** هو منظومة سحابية ومحلية متكاملة مصممة خصيصاً لتلبية متطلبات أصحاب معارض ومصانع وورش الأثاث والموبيليا. صُممت الواجهات بواقعية لخدمة صاحب العمل غير المتخصص تقنياً عبر أزرار واضحة وضخمة (Touch-friendly >= 44px)، ومصطلحات مالية شعبية ومفهومة (**له / عليه**) بدلاً من المصطلحات المحاسبية المعقدة، مع تدفق بيانات آلي وشامل بحيث تُسجل المعاملة مرة واحدة فقط وتنعكس في كافة أرجاء النظام (المخازن، الخزينة، أرصدة العملاء والموردين، رواتب العمال، والتقارير).

---

## 🚀 بيانات الدخول الافتراضية (Default Credentials)

تم تهيئة قاعدة البيانات بحسابات تجريبية واقعية جاهزة للعمل فوراً:

| الدور (Role) | البريد الإلكتروني (Email) | كلمة المرور (Password) | الصلاحيات (Access) |
|---|---|---|---|
| **المالك (Owner / Super Admin)** | `admin@warsha.local` | `admin123456` | وصول كامل لكافة الشاشات، الأرباح، التكاليف، والإعدادات |
| **مسؤول المبيعات (Cashier / Sales)** | `cashier@warsha.local` | `cashier123456` | أوامر الشغل، العملاء، التحصيل، الخزينة اليومية |

> 💡 **ملاحظة أمان**: يُنصح بتغيير كلمات المرور الافتراضية فور تسجيل الدخول الأول من شاشة "الملف الشخصي" أو "الإعدادات".

---

## 🛠️ المتطلبات الفنية والتقنيات (Tech Stack)

- **Backend**: PHP 8.2 / 8.3 + Laravel 12
- **Database**: MySQL 8.0+
- **Frontend**: Blade + Livewire 3 + Alpine.js + Tailwind CSS v4 (Vite)
- **Arabic Typography**: خط **Cairo** مدمج محلياً 100% داخل المشروع (بدون أي اعتماد على CDN خارجي أثناء التشغيل)
- **PDF Engine**: حزمة `mPDF` المتخصصة في التشكيل والربط السليم للحروف العربية (Arabic Reshaping & Bi-directional text)
- **Excel Export**: `maatwebsite/excel` جداول منسقة باللغة العربية واتجاه RTL
- **Charts**: `Chart.js` رسوم بيانية تفاعلية
- **Security & Permissions**: `spatie/laravel-permission` + Form Requests + Policies

---

## 📋 الوحدات والوظائف الرئيسية (Core Modules)

### 1. أوامر الشغل والتصنيع (Work Orders)
- **أمر شغل فردي**: سحب المواد والخامات من مخزون الورشة الداخلي، احتساب التكلفة بالمتوسط المرجح، وسعر شامل الخامات والمصنعية.
- **أمر شغل شركة**: توريد الخشب كـ **أمانة (Custody)** في مستودع مستقل تماماً ومفصول عن أصول الورشة، واحتساب أجور المصنعية فقط من جدول أسعار خدمات الشركة.
- **مقاولات باطن (ورش خارجية)**: إسناد خدمات (أويمة، خراطة، دهانات أفران) لورش خارجية وقيدها كمصروف مستحق للورشة الخارجية.
- **دورة حالات مؤتمتة**: (جديد ← قيد التنفيذ ← جاهز للتسليم ← تم التسليم ← ملغي) مع سجل تدقيق لكل مرحلة، وخصم المواد آلياً عند بدء التنفيذ والتراجع عنها عند الإلغاء.
- **نقطة بيع المعرض السريعة (POS)**: بيع منتجات الأثاث الجاهزة من المعرض مباشرة بنقرة واحدة وإصدار فاتورة نقدية فورية.

### 2. التحصيلات والأقساط (Collections & Installments)
- خيارات سداد متعددة: نقدي كامل، عربون + دفعة عند الاستلام، أو جدول أقساط دورية.
- احتساب آلي للأقساط ومواعيد استحقاقها وتنبيه فوري بالأقساط المتأخرة على لوحة التحكم.
- إرسال تذكيرات فورية للعملاء بروابط واتساب مباشرة بضغطة زر.

### 3. المخزن وأمانات الخشب (Inventory & Custody)
- تتبع الخامات (أخشاب، إكسسوارات، دهانات) والمنتجات الجاهزة مع وحدات القياس ومعاملات التحويل وحد الطلب الأدنى.
- التقييم المالي للمخزون بالمتوسط المرجح (Weighted Average Cost).
- سجل أمانات خشب الشركات: (وارد، مستخدم في الأوامر، مرتجع للشركة، هالك، رصيد متبقي).
- نظام الجرد الدوري (Stocktaking) واكتشاف الفروقات والاعتماد بضغطة زر.

### 4. الخزينة والمصروفات اليومية (Treasury & Petty Cash)
- نموذج تسجيل مصروفات فائق البساطة (3 حقول فقط: البند ← المبلغ ← البيان).
- صناديق نقدية متعددة (الخزينة الرئيسية، درج المعرض، محافظ إلكترونية، حساب بنكي) مع إمكانية التحويل البيني.
- إقفال اليومية ومطابقة الرصيد الدفتري مع الرصيد الفعلي ورصد أي عجز أو زيادة مع إمكانية إعادة الفتح للمالك.

### 5. شؤون العمال ومسيرات الرواتب (Workers & Payroll)
- أنظمة محاسبة مرنة: يومية، أسبوعية، وشهرية.
- شيت حضور وغياب يومي بنقرة واحدة لكافة العمال في شاشة واحدة.
- متابعة السلف والاستقطاعات والمكافآت وأعمال التركيب بالقطعة لكل عامل.
- احتساب آلي شامل لمسير الرواتب وترحيل الصرف للخزينة النقدية وطباعة قسيمة الراتب (Payslip).

### 6. مبيعات النشارة (Sawdust Sales)
- تسجيل مبيعات النشارة وعوادم الأخشاب (شيكارة / طن / نقلة سيارة).
- الربط الفوري بإيرادات الخزينة أو قيد المبلغ على حساب المشتري الآجل.

### 7. مركز التقارير الشامل والتصدير (Reports Center)
- أكثر من 25 تقريراً شاملاً تغطي: المبيعات، الأرباح والخسائر (P&L)، ربحية كل أمر شغل، كشوف حسابات العملاء والموردين، أعمار الديون، حركة المخزون، وسجلات الرقابة.
- تصدير فوري لجميع التقارير إلى **PDF (عربي سليم)**، **Excel**، و**طباعة مباشرة** مع ترويسة وهوية المعرض الديناميكية.

### 8. لوحة الإعدادات وتخصيص المالك (Dynamic Settings)
- التحكم الكامل باسم المعرض، الشعار، أرقام الهواتف، وروابط الواتساب والسوشيال ميديا.
- تخصيص ألوان النظام (Primary / Secondary) مع منتقي ألوان ومعاينة حية ودعم الوضعين الفاتح والداكن.
- إدارة كافة القوائم المنسدلة ذاتياً (أنواع الأخشاب، فئات المصروفات، الوحدات، طرق السداد).
- أخذ نسخ احتياطية لقاعدة البيانات (Backups).

---

## 💻 طريقة التثبيت والتشغيل المحلي (Installation Guide)

### 1. استنساخ المشروع وتهيئة ملف البيئة:
```bash
cd c:\laragon\www\Warsha-ERP
copy .env.example .env
```

تأكد من ضبط الاتصال بقاعدة البيانات في ملف `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=warsha_erp
DB_USERNAME=root
DB_PASSWORD=

APP_LOCALE=ar
APP_TIMEZONE=Africa/Cairo
```

### 2. تثبيت الحزم وتوليد المفتاح:
```bash
composer install
php artisan key:generate
```

### 3. تهيئة الجداول وتوليد البيانات الأولية:
```bash
php artisan migrate:fresh --seed
```

### 4. بناء ملفات الواجهة والأنماط (Vite):
```bash
npm install
npm run build
```

### 5. تشغيل السيرفر المحلي:
إذا كنت تستخدم Laragon أو XAMPP، يعمل المشروع مباشرة عبر:
```text
http://warsha-erp.test  أو  http://localhost/Warsha-ERP/public
```
أو عبر أمر Laravel المدمج:
```bash
php artisan serve
```

---

## 🧪 تشغيل الاختبارات الآلية (Automated Testing)

يحتوي النظام على اختبارات آلية شاملة تغطي كافة دورات العمل والقيود المالية والمخزنية:
```bash
php artisan test
```

---

## ⏰ جدولة المهام والنسخ الاحتياطي (Cron & Scheduler)

لتشغيل فحص الأقساط المستحقة والنسخ الاحتياطي اليومي تلقائياً، أضف هذا السطر إلى جدولة المهام (Crontab في لينكس أو Task Scheduler في ويندوز):

```bash
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

---

## 🇬🇧 English Summary

**Warsha-ERP** is a comprehensive, production-ready ERP system designed for Furniture Showrooms and Carpentry Workshops. Built with Laravel 12, Livewire 3, Alpine.js, Tailwind CSS, and local Cairo Arabic typography.

### Highlights:
- **Zero accounting jargon**: Tailored for non-technical workshop owners using intuitive Arabic labels (*له / عليه*).
- **Segregated Custody Stock**: Customer company wood is stored and tracked separately as custody (*أمانة*), never counted as workshop asset.
- **Dynamic Theming & Settings**: Fully customizable brand colors, logos, phones, and dropdowns without writing a single line of code.
- **Config-Driven Report Engine**: 25+ comprehensive reports exportable to Arabic-shaped PDF (via mPDF), Excel, and Print.
- **Automated Payroll**: Real-time worker attendance, advances, bonuses, deductions, piece-rate installation fees, and payslip generation.

---

**تم التطوير بعناية واحترافية ليضمن أعلى معايير الجودة والأداء لقطاع الأثاث والموبيليا.**
