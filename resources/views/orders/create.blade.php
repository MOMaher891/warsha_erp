@extends('layouts.app')

@section('content')
<div class="max-w-5xl mx-auto space-y-6" x-data="orderForm()">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-primary-var">إنشاء أمر شغل / طلب تصنيع جديد</h1>
            <p class="theme-text-muted text-sm">إدخال بنود الطلب، تحديد نوع العقد، وتخصيص الخامات المستهلكة من المخزن</p>
        </div>
        <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← عودة للأوامر
        </a>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 dark:bg-rose-950/40 dark:border-rose-800 dark:text-rose-300 text-sm font-bold">
            {{ $errors->first() }}
        </div>
    @endif

    <form method="POST" action="{{ route('orders.store') }}" class="space-y-6">
        @csrf

        <!-- SECTION 1: BASIC INFO -->
        <div class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-6">
            <h3 class="text-lg font-black text-amber-600 border-b theme-border pb-3">1. البيانات الأساسية للطلب</h3>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                <div>
                    <label class="block text-sm font-bold mb-2">نوع أمر الشغل <span class="text-rose-500">*</span></label>
                    <select name="order_type" x-model="orderType" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        <option value="individual">عميل فردي (خامات من مخزننا + مصنعية)</option>
                        <option value="company">شركة (أمانة خشب من الشركة + مصنعية فقط)</option>
                        <option value="subcontract">ورشة باطن خارجية (خدمة مسندة للغير)</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">العميل</label>
                    <select name="customer_id" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        <option value="">عميل نقدي بدون حساب</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" {{ (old('customer_id') == $c->id || $selectedCustomerId == $c->id) ? 'selected' : '' }}>
                                {{ $c->name }} ({{ $c->type === 'company' ? 'شركة' : 'فرد' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">تاريخ تسجيل الطلب <span class="text-rose-500">*</span></label>
                    <input type="date" name="order_date" value="{{ old('order_date', date('Y-m-d')) }}" required class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div>
                    <label class="block text-sm font-bold mb-2">تاريخ التسليم المتوقع للعميل</label>
                    <input type="date" name="expected_delivery_date" value="{{ old('expected_delivery_date') }}" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-bold mb-2">ملاحظات ومواصفات عامة</label>
                    <input type="text" name="notes" placeholder="ملاحظات على الدهان، المقاسات الخاصة، شروط التوصيل..." class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>
            </div>
        </div>

        <!-- SECTION 2: ORDER ITEMS -->
        <div class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-4">
            <div class="flex items-center justify-between border-b theme-border pb-3">
                <div>
                    <h3 class="text-lg font-black text-amber-600">2. بنود ومصنوعات أمر الشغل</h3>
                    <p class="text-xs theme-text-muted">المنتجات أو الغرف أو الأبواب المطلوب تنفيذها وتسعيرها</p>
                </div>
                <button type="button" @click="addItem()" class="btn-primary px-4 py-2 rounded-xl text-xs font-bold">
                    + إضافة صنف آخر
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="index">
                    <div class="p-4 rounded-2xl border theme-border bg-slate-50 dark:bg-slate-800/40 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                        <div class="sm:col-span-5">
                            <label class="block text-xs font-bold mb-1">اسم الصنف والمواصفات</label>
                            <input type="text" :name="'items[' + index + '][item_name]'" x-model="item.item_name" required placeholder="مثال: باب شقة قشرة زان 90*210 سم" class="w-full h-11 px-3 rounded-xl border theme-border bg-white dark:bg-slate-800 text-sm font-semibold">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1">الكمية</label>
                            <input type="number" step="0.01" min="0.01" :name="'items[' + index + '][quantity]'" x-model.number="item.quantity" required class="w-full h-11 px-3 rounded-xl border theme-border bg-white dark:bg-slate-800 text-sm font-semibold">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1">سعر الوحدة (ج.م)</label>
                            <input type="number" step="0.01" min="0" :name="'items[' + index + '][unit_price]'" x-model.number="item.unit_price" required class="w-full h-11 px-3 rounded-xl border theme-border bg-white dark:bg-slate-800 text-sm font-semibold">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold mb-1">الإجمالي</label>
                            <div class="h-11 px-3 rounded-xl border theme-border bg-slate-100 dark:bg-slate-700 flex items-center font-black text-sm text-emerald-600" x-text="(item.quantity * item.unit_price).toFixed(2) + ' ج.م'">
                            </div>
                        </div>
                        <div class="sm:col-span-1 flex items-end justify-center">
                            <button type="button" @click="removeItem(index)" x-show="items.length > 1" class="h-11 w-11 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/40 flex items-center justify-center font-bold">
                                🗑️
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- SECTION 3: MATERIALS FROM STOCK -->
        <div class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8 space-y-4" x-show="orderType !== 'subcontract'">
            <div class="flex items-center justify-between border-b theme-border pb-3">
                <div>
                    <h3 class="text-lg font-black text-purple-600">3. الخامات المخصومة لأمر الشغل (تخصم تلقائياً عند بدء التنفيذ)</h3>
                    <p class="text-xs theme-text-muted">تحديد الأخشاب، المسامير، أو المواد المستهلكة من المخزن</p>
                </div>
                <button type="button" @click="addMaterial()" class="px-4 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-white text-xs font-bold">
                    + إضافة خامة
                </button>
            </div>

            <div class="space-y-3">
                <template x-for="(mat, mIndex) in materials" :key="mIndex">
                    <div class="p-4 rounded-2xl border theme-border bg-slate-50 dark:bg-slate-800/40 grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                        <div class="sm:col-span-5">
                            <label class="block text-xs font-bold mb-1">اختر الخامة من المخزن</label>
                            <select :name="'materials[' + mIndex + '][item_id]'" x-model="mat.item_id" @change="onMaterialSelect(mIndex)" class="w-full h-11 px-3 rounded-xl border theme-border bg-white dark:bg-slate-800 text-sm font-semibold">
                                <option value="">-- اختر الصنف --</option>
                                @foreach($items as $itm)
                                    <option value="{{ $itm->id }}" data-cost="{{ $itm->cost_price }}" data-name="{{ $itm->name }}">
                                        {{ $itm->name }} (رصيد: {{ format_qty($itm->current_stock) }})
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" :name="'materials[' + mIndex + '][material_name]'" x-model="mat.material_name">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-bold mb-1">الكمية المصروفة</label>
                            <input type="number" step="0.001" min="0.001" :name="'materials[' + mIndex + '][quantity]'" x-model.number="mat.quantity" class="w-full h-11 px-3 rounded-xl border theme-border bg-white dark:bg-slate-800 text-sm font-semibold">
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block text-xs font-bold mb-1">سعر التكلفة التقديري</label>
                            <input type="number" step="0.01" :name="'materials[' + mIndex + '][unit_cost]'" x-model.number="mat.unit_cost" class="w-full h-11 px-3 rounded-xl border theme-border bg-white dark:bg-slate-800 text-sm font-semibold">
                        </div>
                        <div class="sm:col-span-1 flex items-end justify-center">
                            <button type="button" @click="removeMaterial(mIndex)" class="h-11 w-11 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 dark:bg-rose-950/40 flex items-center justify-center font-bold">
                                🗑️
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- SECTION 4: TOTALS & SUBMIT -->
        <div class="theme-bg-surface border theme-border rounded-3xl p-6 sm:p-8">
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 items-center">
                <div>
                    <label class="block text-sm font-bold mb-2">قيمة الخصم الممنوح (ج.م)</label>
                    <input type="number" step="0.01" min="0" name="discount_amount" x-model.number="discount" class="w-full h-12 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                </div>

                <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 text-center">
                    <span class="text-xs font-bold theme-text-muted">إجمالي البنود:</span>
                    <p class="text-xl font-black text-slate-800 dark:text-slate-200" x-text="calculateSubtotal().toFixed(2) + ' ج.م'"></p>
                </div>

                <div class="p-4 rounded-2xl bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/40 text-center">
                    <span class="text-xs font-bold theme-text-muted">الصافي النهائي المطلوب:</span>
                    <p class="text-2xl font-black text-emerald-600" x-text="calculateFinal().toFixed(2) + ' ج.م'"></p>
                </div>
            </div>

            <div class="mt-8">
                <button type="submit" class="w-full h-14 btn-primary rounded-2xl font-black text-lg shadow-xl shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
                    <span>حفظ أمر الشغل وتوليد الفاتورة</span>
                    <span class="text-2xl">✓</span>
                </button>
            </div>
        </div>

    </form>

</div>

<script>
    function orderForm() {
        return {
            orderType: 'individual',
            discount: 0,
            items: [
                { item_name: '', quantity: 1, unit_price: 0, notes: '' }
            ],
            materials: [],
            addItem() {
                this.items.push({ item_name: '', quantity: 1, unit_price: 0, notes: '' });
            },
            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },
            addMaterial() {
                this.materials.push({ item_id: '', material_name: '', quantity: 1, unit_cost: 0 });
            },
            removeMaterial(index) {
                this.materials.splice(index, 1);
            },
            onMaterialSelect(index) {
                const select = document.querySelector(`select[name="materials[${index}][item_id]"]`);
                const option = select.options[select.selectedIndex];
                if (option) {
                    this.materials[index].material_name = option.getAttribute('data-name') || '';
                    this.materials[index].unit_cost = parseFloat(option.getAttribute('data-cost') || 0);
                }
            },
            calculateSubtotal() {
                return this.items.reduce((sum, item) => sum + ((item.quantity || 0) * (item.unit_price || 0)), 0);
            },
            calculateFinal() {
                const sub = this.calculateSubtotal();
                return Math.max(0, sub - (this.discount || 0));
            }
        };
    }
</script>
@endsection
