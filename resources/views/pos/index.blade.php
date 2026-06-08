@extends('layouts.app')

@section('content')
<div x-data="posSystem()" class="flex flex-col lg:flex-row gap-6 h-[calc(100vh-120px)]">

    <!-- Product Section -->
    <div class="flex-1 flex flex-col min-w-0 bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <!-- Search & Filter -->
        <div class="p-4 border-b border-gray-100 space-y-4">
            <div class="relative">
                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                    <svg class="w-4 h-4 text-gray-500" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 20 20">
                        <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19 19-4-4m0-7A7 7 0 1 1 1 8a7 7 0 0 1 14 0Z"/>
                    </svg>
                </div>
                <input type="text" x-model="searchQuery" class="block w-full p-2.5 pl-10 text-sm text-gray-900 border border-gray-300 rounded-lg bg-gray-50 focus:ring-blue-500 focus:border-blue-500" placeholder="Cari produk atau scan barcode...">
            </div>

            <div class="flex gap-2 overflow-x-auto pb-2 scrollbar-hide">
                <button @click="selectedCategory = 'all'" :class="selectedCategory === 'all' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'" class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition-colors">
                    Semua
                </button>
                @foreach($categories as $category)
                <button @click="selectedCategory = '{{ $category->id }}'" :class="selectedCategory === '{{ $category->id }}' ? 'bg-blue-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200'" class="px-4 py-2 rounded-full text-xs font-medium whitespace-nowrap transition-colors">
                    {{ $category->name }}
                </button>
                @endforeach
            </div>
        </div>

        <!-- Product Grid -->
        <div class="flex-1 overflow-y-auto p-4">
            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-4 gap-4">
                <template x-for="product in filteredProducts()" :key="product.id">
                    <div @click="addToCart(product)" class="group bg-white border border-gray-200 rounded-xl overflow-hidden cursor-pointer hover:border-blue-500 hover:shadow-md transition-all">
                        <div class="aspect-square bg-gray-100 relative overflow-hidden">
                            <img :src="product.image || 'https://via.placeholder.com/300'" class="object-cover w-full h-full group-hover:scale-110 transition-transform duration-300">
                            <div class="absolute top-2 right-2 bg-white/90 backdrop-blur px-2 py-1 rounded-lg shadow-sm">
                                <span class="text-xs font-bold text-blue-600" x-text="formatCurrency(product.price)"></span>
                            </div>
                        </div>
                        <div class="p-3">
                            <h4 class="text-sm font-semibold text-gray-800 truncate" x-text="product.name"></h4>
                            <p class="text-xs text-gray-500 mt-1" x-text="product.category_name"></p>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Cart Section -->
    <div class="w-full lg:w-[400px] flex flex-col bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
        <div class="p-4 border-b border-gray-100 flex items-center justify-between bg-gray-50/50">
            <h3 class="font-bold text-gray-900 flex items-center gap-2">
                <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>
                Pesanan Baru
            </h3>
            <button @click="clearCart()" class="text-xs text-red-500 hover:underline">Hapus Semua</button>
        </div>

        <!-- Cart Items -->
        <div class="flex-1 overflow-y-auto p-4 space-y-4">
            <template x-if="cart.length === 0">
                <div class="h-full flex flex-col items-center justify-center text-gray-400 space-y-2 opacity-60">
                    <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                    <p class="text-sm">Keranjang masih kosong</p>
                </div>
            </template>

            <template x-for="(item, index) in cart" :key="index">
                <div class="flex items-start gap-3 bg-gray-50 p-3 rounded-xl border border-gray-100 group">
                    <div class="flex-1 min-w-0">
                        <h4 class="text-sm font-semibold text-gray-800 truncate" x-text="item.name"></h4>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-xs text-blue-600 font-medium" x-text="formatCurrency(item.price)"></span>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-2">
                        <div class="flex items-center bg-white rounded-lg border border-gray-200 overflow-hidden">
                            <button @click="updateQty(index, -1)" class="p-1 hover:bg-gray-100 text-gray-500">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4"></path></svg>
                            </button>
                            <span class="px-2 text-xs font-bold text-gray-700 w-8 text-center" x-text="item.qty"></span>
                            <button @click="updateQty(index, 1)" class="p-1 hover:bg-gray-100 text-gray-500">
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                            </button>
                        </div>
                        <span class="text-sm font-bold text-gray-900" x-text="formatCurrency(item.price * item.qty)"></span>
                    </div>
                </div>
            </template>
        </div>

        <!-- Summary & Checkout -->
        <div class="p-4 bg-gray-50 border-t border-gray-100 space-y-3">
            <div class="flex justify-between text-sm text-gray-600">
                <span>Subtotal</span>
                <span class="font-medium" x-text="formatCurrency(subtotal)"></span>
            </div>
            <div class="flex justify-between text-sm text-gray-600">
                <span>Pajak (11%)</span>
                <span class="font-medium" x-text="formatCurrency(tax)"></span>
            </div>
            <div class="flex justify-between text-lg font-bold text-gray-900 pt-2 border-t border-gray-200">
                <span>Total</span>
                <span class="text-blue-600" x-text="formatCurrency(total)"></span>
            </div>

            <button @click="processPayment()" :disabled="cart.length === 0" class="w-full mt-4 bg-blue-600 hover:bg-blue-700 disabled:bg-gray-300 text-white font-bold py-3 rounded-xl shadow-lg shadow-blue-200 transition-all flex items-center justify-center gap-2">
                Bayar Sekarang
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"></path></svg>
            </button>
        </div>
    </div>

    <!-- Payment Modal (Simplied) -->
    <div x-show="showPaymentModal" class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm" x-cloak>
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden" @click.away="showPaymentModal = false">
            <div class="p-6 text-center">
                <div class="w-16 h-16 bg-green-100 text-green-600 rounded-full flex items-center justify-center mx-auto mb-4">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                </div>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Pilih Metode Pembayaran</h3>
                <p class="text-sm text-gray-500 mb-6">Total yang harus dibayar: <span class="font-bold text-gray-900" x-text="formatCurrency(total)"></span></p>

                <div class="grid grid-cols-2 gap-3 mb-6">
                    <button class="p-4 border-2 border-gray-100 rounded-xl hover:border-blue-500 hover:bg-blue-50 transition-all flex flex-col items-center gap-2">
                        <span class="text-2xl">💵</span>
                        <span class="text-xs font-bold">Tunai</span>
                    </button>
                    <button class="p-4 border-2 border-gray-100 rounded-xl hover:border-blue-500 hover:bg-blue-50 transition-all flex flex-col items-center gap-2">
                        <span class="text-2xl">💳</span>
                        <span class="text-xs font-bold">Debit/Kredit</span>
                    </button>
                    <button class="p-4 border-2 border-gray-100 rounded-xl hover:border-blue-500 hover:bg-blue-50 transition-all flex flex-col items-center gap-2">
                        <span class="text-2xl">📱</span>
                        <span class="text-xs font-bold">QRIS</span>
                    </button>
                    <button class="p-4 border-2 border-gray-100 rounded-xl hover:border-blue-500 hover:bg-blue-50 transition-all flex flex-col items-center gap-2">
                        <span class="text-2xl">🏦</span>
                        <span class="text-xs font-bold">Transfer</span>
                    </button>
                </div>

                <button @click="showPaymentModal = false" class="w-full bg-gray-100 hover:bg-gray-200 text-gray-600 font-bold py-3 rounded-xl transition-all">
                    Batal
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js" defer></script>
<script>
    function posSystem() {
        return {
            searchQuery: '',
            selectedCategory: 'all',
            cart: [],
            showPaymentModal: false,
            products: @json($products),

            filteredProducts() {
                return this.products.filter(p => {
                    const matchSearch = p.name.toLowerCase().includes(this.searchQuery.toLowerCase()) ||
                                      (p.barcode && p.barcode.includes(this.searchQuery));
                    const matchCategory = this.selectedCategory === 'all' || p.category_id == this.selectedCategory;
                    return matchSearch && matchCategory;
                });
            },

            addToCart(product) {
                const existing = this.cart.find(item => item.id === product.id);
                if (existing) {
                    existing.qty++;
                } else {
                    this.cart.push({
                        id: product.id,
                        name: product.name,
                        price: product.price,
                        qty: 1
                    });
                }
            },

            updateQty(index, delta) {
                this.cart[index].qty += delta;
                if (this.cart[index].qty < 1) {
                    this.cart.splice(index, 1);
                }
            },

            clearCart() {
                if(confirm('Hapus semua pesanan?')) this.cart = [];
            },

            formatCurrency(value) {
                return new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR',
                    minimumFractionDigits: 0
                }).format(value);
            },

            get subtotal() {
                return this.cart.reduce((sum, item) => sum + (item.price * item.qty), 0);
            },

            get tax() {
                return this.subtotal * 0.11;
            },

            get total() {
                return this.subtotal + this.tax;
            },

            processPayment() {
                this.showPaymentModal = true;
            }
        }
    }
</script>

<style>
    [x-cloak] { display: none !important; }
    .scrollbar-hide::-webkit-scrollbar { display: none; }
    .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>
@endsection
