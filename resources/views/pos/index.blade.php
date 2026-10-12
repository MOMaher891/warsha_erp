@extends('layouts.app')

@section('content')
<div class="space-y-6" x-data="posApp()">

    <div class="flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-black text-primary-var">نقطة بيع المعرض الفورية (Showroom POS)</h1>
            <p class="theme-text-muted text-sm">بيع المنتجات الجاهزة من المعرض فورياً بضغطة زر وطباعة البون والخصم من المخزن</p>
        </div>
        <a href="{{ route('orders.index') }}" class="px-4 py-2 rounded-xl border theme-border font-bold text-sm hover:bg-slate-100 dark:hover:bg-slate-800">
            ← أوامر الشغل
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        <!-- PRODUCTS SELECTION GRID (7 COLS) -->
        <div class="lg:col-span-7 space-y-4">
            
            <!-- Search & Filter -->
            <div class="theme-bg-surface border theme-border rounded-3xl p-4 flex gap-3">
                <input type="text" x-model="search" placeholder="ابحث عن منتج جاهز بالمعرض..." class="flex-1 h-11 px-4 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
            </div>

            <!-- Product Cards -->
            <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                <template x-for="product in filteredProducts" :key="product.id">
                    <button type="button" @click="addToCart(product)" class="p-4 rounded-3xl theme-bg-surface border theme-border hover:border-amber-500 hover:shadow-lg transition-all text-right flex flex-col justify-between group active:scale-95">
                        <div>
                            <span class="text-xs font-bold px-2 py-0.5 rounded-lg bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300" x-text="product.category?.name || 'أثاث'"></span>
                            <h4 class="font-extrabold text-sm sm:text-base mt-2 group-hover:text-amber-600 line-clamp-2" x-text="product.name"></h4>
                            <span class="text-xs theme-text-muted block mt-1">المتاح بالمعرض: <span class="font-bold text-slate-700 dark:text-slate-200" x-text="product.current_stock"></span></span>
                        </div>
                        <div class="mt-3 pt-2 border-t theme-border flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-400">السعر:</span>
                            <span class="font-black text-emerald-600 text-sm sm:text-base" x-text="parseFloat(product.sale_price || product.cost_price).toFixed(2) + ' ج.م'"></span>
                        </div>
                    </button>
                </template>
            </div>

            <div x-show="filteredProducts.length === 0" class="p-8 text-center theme-bg-surface border theme-border rounded-3xl theme-text-muted" style="display: none;">
                لا توجد منتجات مطابقة لعملية البحث أو لا يوجد رصيد متاح في المعرض.
            </div>
        </div>

        <!-- CART & CHECKOUT (5 COLS) -->
        <div id="posCartSection" class="lg:col-span-5 theme-bg-surface border theme-border rounded-3xl p-4 sm:p-6 space-y-5 lg:sticky lg:top-24">
            
            <div class="flex items-center justify-between border-b theme-border pb-3">
                <h3 class="font-black text-lg text-primary-var">فاتورة البيع الحالية</h3>
                <button type="button" @click="cart = []" x-show="cart.length > 0" class="text-xs font-bold text-rose-500 hover:underline">
                    تفريغ السلة 🗑️
                </button>
            </div>

            <form method="POST" action="{{ route('pos.store') }}" class="space-y-4">
                @csrf

                <!-- Customer Selection -->
                <div>
                    <label class="block text-xs font-bold mb-1">العميل (اختياري)</label>
                    <select name="customer_id" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        <option value="">عميل نقدي مباشر</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->primaryPhone() ?? '-' }})</option>
                        @endforeach
                    </select>
                </div>

                <!-- Cart Items List -->
                <div class="space-y-2 max-h-56 overflow-y-auto divide-y theme-border">
                    <template x-for="(item, index) in cart" :key="item.id">
                        <div class="pt-2 flex items-center justify-between gap-2 text-sm">
                            <div class="min-w-0 flex-1">
                                <span class="font-bold block truncate" x-text="item.name"></span>
                                <span class="text-xs font-black text-emerald-600" x-text="parseFloat(item.price).toFixed(2) + ' ج.م'"></span>
                            </div>
                            
                            <!-- Quantity Controls -->
                            <div class="flex items-center gap-1">
                                <button type="button" @click="decreaseQty(index)" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center font-bold text-sm">-</button>
                                <span class="w-8 text-center font-black" x-text="item.qty"></span>
                                <button type="button" @click="increaseQty(index)" class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center font-bold text-sm">+</button>
                            </div>

                            <span class="font-black text-xs min-w-[70px] text-left" x-text="(item.qty * item.price).toFixed(2) + ' ج.م'"></span>
                            
                            <button type="button" @click="removeFromCart(index)" class="text-rose-500 font-bold p-1">✕</button>

                            <!-- Hidden inputs for backend -->
                            <input type="hidden" :name="'items[' + index + '][id]'" :value="item.id">
                            <input type="hidden" :name="'items[' + index + '][qty]'" :value="item.qty">
                            <input type="hidden" :name="'items[' + index + '][price]'" :value="item.price">
                        </div>
                    </template>

                    <div x-show="cart.length === 0" class="py-6 text-center theme-text-muted text-xs">
                        السلة فارغة. انقر على أي صنف لإضافته للفاتورة.
                    </div>
                </div>

                <!-- Payment Details -->
                <div class="border-t theme-border pt-4 space-y-3" x-show="cart.length > 0">
                    
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">الخزينة المستلمة</label>
                            <select name="cash_box_id" required class="w-full h-11 px-2.5 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                                @foreach($cashBoxes as $box)
                                    <option value="{{ $box->id }}">{{ $box->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">طريقة السداد</label>
                            <select name="payment_method" required class="w-full h-11 px-2.5 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-xs font-semibold">
                                <option value="cash">كاش نقدي</option>
                                <option value="bank_transfer">تحويل بنكي</option>
                                <option value="wallet">محفظة / إنستاباي</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold mb-1">الخصم (ج.م)</label>
                            <input type="number" step="0.01" min="0" name="discount" x-model.number="discount" class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-semibold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold mb-1">المبلغ المسدد (كاش)</label>
                            <input type="number" step="0.01" min="0" name="paid_amount" :value="calculateTotal()" required class="w-full h-11 px-3 rounded-xl border theme-border bg-slate-50 dark:bg-slate-800 text-sm font-black text-emerald-600">
                        </div>
                    </div>

                    <!-- Totals Box -->
                    <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 flex items-center justify-between text-base font-black">
                        <span>إجمالي الفاتورة:</span>
                        <span class="text-xl text-amber-600" x-text="calculateTotal().toFixed(2) + ' ج.م'"></span>
                    </div>

                    <button type="submit" class="w-full h-14 btn-primary rounded-2xl font-black text-base shadow-lg shadow-amber-500/25 flex items-center justify-center gap-2 cursor-pointer active:scale-98">
                        <span>إتمام البيع وطباعة البون</span>
                        <span class="text-xl">🖨️</span>
                    </button>
                </div>

            </form>

        </div>

    <!-- Mobile Floating Cart Bar -->
    <div x-show="cart.length > 0" class="lg:hidden fixed bottom-4 left-4 right-4 z-40 bg-amber-500 text-white p-3.5 rounded-2xl shadow-2xl flex items-center justify-between" style="display: none;">
        <div>
            <span class="text-xs font-bold block" x-text="cart.length + ' صنف بالسلة'"></span>
            <span class="font-black text-base" x-text="calculateTotal().toFixed(2) + ' ج.م'"></span>
        </div>
        <button type="button" @click="document.getElementById('posCartSection').scrollIntoView({ behavior: 'smooth' })" class="px-4 py-2 bg-white text-slate-900 rounded-xl font-bold text-xs shadow-sm">
            إتمام الفاتورة 🛒
        </button>
    </div>

</div>

<script>
    function posApp() {
        return {
            search: '',
            discount: 0,
            allProducts: {!! json_encode($finishedProducts) !!},
            cart: [],
            get filteredProducts() {
                if (!this.search.trim()) return this.allProducts;
                const term = this.search.toLowerCase();
                return this.allProducts.filter(p => p.name.toLowerCase().includes(term) || (p.code && p.code.toLowerCase().includes(term)));
            },
            addToCart(product) {
                const existing = this.cart.find(item => item.id === product.id);
                if (existing) {
                    existing.qty += 1;
                } else {
                    this.cart.push({
                        id: product.id,
                        name: product.name,
                        price: parseFloat(product.sale_price || product.cost_price || 0),
                        qty: 1
                    });
                }
            },
            increaseQty(index) {
                this.cart[index].qty += 1;
            },
            decreaseQty(index) {
                if (this.cart[index].qty > 1) {
                    this.cart[index].qty -= 1;
                } else {
                    this.removeFromCart(index);
                }
            },
            removeFromCart(index) {
                this.cart.splice(index, 1);
            },
            calculateSubtotal() {
                return this.cart.reduce((sum, item) => sum + (item.qty * item.price), 0);
            },
            calculateTotal() {
                return Math.max(0, this.calculateSubtotal() - (this.discount || 0));
            }
        };
    }
</script>
@endsection
