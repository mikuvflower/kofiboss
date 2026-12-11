@extends('layouts.app')
@section('title', 'Sales · Kofiboss')
@section('page-heading', 'Sales')
@section('content')
<div
    x-data="posScreen()"
    x-on:pos-search.window="search = $event.detail"
    class="grid h-[calc(100vh-8rem)] grid-cols-1 overflow-x-hidden md:h-[calc(100vh-3.5rem)] md:grid-cols-[minmax(0,1fr)_330px] xl:grid-cols-[minmax(0,1fr)_370px]"
>
    <section class="flex h-full min-h-0 min-w-0 flex-col border-r border-kofi-line">
        <div class="flex items-center gap-3 border-b border-kofi-line bg-white px-4 py-3">
            <label class="flex min-h-11 flex-1 items-center gap-3 rounded-lg border border-kofi-line bg-kofi-canvas px-3 sm:hidden">
                <span class="text-xl text-kofi-muted" aria-hidden="true">⌕</span>
                <input x-model="search" placeholder="Search items" class="w-full bg-transparent text-sm outline-none">
            </label>
            <div class="hidden min-w-0 flex-1 sm:block">
                <h1 class="truncate text-lg font-semibold" x-text="activeCategoryName()"></h1>
                <p class="text-xs text-kofi-muted"><span x-text="visibleProducts().length"></span> items available</p>
            </div>
            <span class="ml-auto hidden rounded-full bg-kofi-green-soft px-3 py-1 text-xs font-medium text-kofi-green-dark md:inline-flex">Tap an item to add</span>
        </div>

        <nav class="relative z-10 grid shrink-0 grid-cols-3 gap-1 border-b border-kofi-line bg-white px-2 py-2 sm:grid-cols-6" aria-label="Product categories">
            @foreach($categories as $cat)
                <button type="button" @click="category={{ $cat->id }}" :aria-current="category==={{ $cat->id }}?'page':'false'" :class="category==={{ $cat->id }}?'border-kofi-green text-kofi-green-dark':'border-transparent text-kofi-muted'" class="min-w-0 border-b-2 px-1 py-2 text-center text-xs font-medium leading-tight sm:px-2 sm:text-sm">
                    <span class="block text-lg">☕</span>{{ $cat->name }}
                </button>
            @endforeach
        </nav>

        <div class="min-h-0 flex-1 overflow-y-auto p-3 sm:p-4">
            <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-4 2xl:grid-cols-5">
                <template x-for="product in visibleProducts()" :key="product.id">
                    <button type="button" @click="openProduct(product)" class="kofi-product-tile flex min-h-32 flex-col overflow-hidden rounded-lg text-left sm:min-h-36">
                        <template x-if="product.image">
                            <img :src="'/storage/'+product.image" :alt="product.name" class="h-20 w-full object-cover sm:h-24">
                        </template>
                        <template x-if="!product.image">
                            <div class="flex h-20 w-full items-center justify-center bg-kofi-green-soft text-3xl font-semibold text-kofi-green sm:h-24" x-text="product.name.slice(0,1).toUpperCase()"></div>
                        </template>
                        <div class="flex min-h-[4.25rem] w-full flex-1 flex-col justify-between p-2.5 sm:p-3">
                            <span class="line-clamp-2 text-sm font-medium leading-snug" x-text="product.name"></span>
                            <span class="mt-2 text-sm font-semibold text-kofi-green-dark" x-text="'₱'+Number(product.base_price).toFixed(2)"></span>
                        </div>
                    </button>
                </template>
                <div x-show="visibleProducts().length === 0" class="col-span-full rounded-lg border border-dashed border-kofi-line bg-white p-8 text-center text-sm text-kofi-muted">
                    No items match your search.
                </div>
            </div>
        </div>
    </section>

    <aside class="hidden min-h-0 flex-col bg-white md:sticky md:top-0 md:flex md:h-[calc(100vh-3.5rem)]">
        <div class="flex h-14 shrink-0 items-center justify-between border-b border-kofi-line px-4">
            <h2 class="text-base font-semibold">Ticket</h2>
            <div class="flex items-center gap-2 text-kofi-muted">
                <span class="rounded-full bg-kofi-green-soft px-2.5 py-1 text-xs font-semibold text-kofi-green-dark" x-text="cart.reduce((sum,item)=>sum+item.quantity,0)+' items'"></span>
                <button type="button" @click="clearCart()" :disabled="cart.length===0" class="kofi-icon-button text-lg disabled:opacity-40" aria-label="Clear ticket">⋮</button>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto p-3">
            <div x-show="cart.length===0" class="flex min-h-40 flex-col items-center justify-center text-center text-kofi-muted">
                <span class="mb-2 text-4xl">▤</span>
                <p class="font-medium">Ticket is empty</p>
                <p class="mt-1 text-xs">Choose an item to start a sale.</p>
            </div>
            <div class="space-y-2">
                <template x-for="(item,index) in cart" :key="index">
                    <article class="rounded-lg border border-kofi-line p-3">
                        <div class="flex justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="truncate text-sm font-semibold" x-text="item.product.name"></h3>
                                <p class="mt-0.5 text-xs text-kofi-muted" x-text="item.product.category?.name==='Add On'?'Add-on':item.cup.name+' · '+item.sugar+' sugar · '+item.ice"></p>
                                <p x-show="item.addons.length" class="mt-1 text-xs text-kofi-muted" x-text="item.addons.map(addon=>addon.name).join(', ')"></p>
                            </div>
                            <span class="shrink-0 text-sm font-semibold" x-text="'₱'+lineTotal(item).toFixed(2)"></span>
                        </div>
                        <div class="mt-2 flex items-center gap-2">
                            <button type="button" @click="item.quantity=Math.max(1,item.quantity-1)" class="min-h-10 min-w-10 rounded-md border border-kofi-line text-lg" aria-label="Decrease quantity">−</button>
                            <span class="min-w-6 text-center text-sm" x-text="item.quantity"></span>
                            <button type="button" @click="item.quantity=Math.min(100,item.quantity+1)" class="min-h-10 min-w-10 rounded-md border border-kofi-line text-lg" aria-label="Increase quantity">+</button>
                            <button type="button" @click="cart.splice(index,1)" class="ml-auto min-h-10 px-2 text-xs font-medium text-rose-600">Remove</button>
                        </div>
                    </article>
                </template>
            </div>
        </div>

        <div class="shrink-0 border-t border-kofi-line bg-white p-4">
            <div class="space-y-2 text-sm">
                <div class="flex justify-between text-kofi-muted"><span>Subtotal</span><span x-text="'₱'+subtotal().toFixed(2)"></span></div>
                @if(auth()->user()->role === 'owner')
                    <label class="flex items-center justify-between gap-3 text-kofi-muted">
                        <span>Discount</span>
                        <input type="number" x-model.number="discount" min="0" :max="subtotal()" class="w-28 rounded-md border border-kofi-line px-2 py-1.5 text-right text-kofi-ink">
                    </label>
                @endif
                <div class="flex justify-between border-t border-kofi-line pt-3 text-base font-semibold"><span>Total</span><span x-text="'₱'+total().toFixed(2)"></span></div>
            </div>
            <button type="button" @click="confirmOpen=true" :disabled="cart.length===0" class="mt-4 min-h-12 w-full rounded-md bg-kofi-green px-4 font-semibold text-white transition hover:bg-kofi-green-dark disabled:cursor-not-allowed disabled:opacity-40">
                Charge <span x-text="'₱'+total().toFixed(2)"></span>
            </button>
        </div>
    </aside>

    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-kofi-line bg-white p-2 shadow-[0_-8px_24px_rgba(20,50,30,0.12)] md:hidden">
        <button type="button" @click="mobileTicketOpen=true" class="flex min-h-12 w-full items-center justify-between rounded-lg bg-kofi-green px-4 text-left text-white">
            <span><b x-text="cart.reduce((sum,item)=>sum+item.quantity,0)+' items'"></b><span class="ml-2 text-sm text-white/85">View ticket</span></span>
            <span class="font-semibold" x-text="'₱'+total().toFixed(2)"></span>
        </button>
    </div>

    <div x-show="mobileTicketOpen" x-cloak class="fixed inset-0 z-40 bg-slate-950/50 md:hidden" @click.self="mobileTicketOpen=false">
        <section class="absolute inset-x-0 bottom-0 flex max-h-[86vh] flex-col rounded-t-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-kofi-line px-4 py-3">
                <div><h2 class="font-semibold">Ticket</h2><p class="text-xs text-kofi-muted" x-text="cart.reduce((sum,item)=>sum+item.quantity,0)+' items'"></p></div>
                <button type="button" @click="mobileTicketOpen=false" class="kofi-icon-button text-xl text-kofi-muted" aria-label="Close ticket">×</button>
            </div>
            <div class="flex-1 space-y-2 overflow-y-auto p-3">
                <div x-show="cart.length===0" class="py-8 text-center text-sm text-kofi-muted">Your ticket is empty.</div>
                <template x-for="(item,index) in cart" :key="index">
                    <article class="rounded-lg border border-kofi-line p-3">
                        <div class="flex justify-between gap-3"><div class="min-w-0"><p class="truncate text-sm font-semibold" x-text="item.product.name"></p><p class="text-xs text-kofi-muted" x-text="item.product.category?.name==='Add On'?'Add-on':item.cup.name+' · '+item.sugar+' sugar · '+item.ice"></p><p x-show="item.addons.length" class="text-xs text-kofi-muted" x-text="item.addons.map(addon=>addon.name).join(', ')"></p></div><b class="text-sm" x-text="'₱'+lineTotal(item).toFixed(2)"></b></div>
                        <div class="mt-2 flex items-center gap-2"><button type="button" @click="item.quantity=Math.max(1,item.quantity-1)" class="min-h-10 min-w-10 rounded-md border border-kofi-line">−</button><span x-text="item.quantity"></span><button type="button" @click="item.quantity=Math.min(100,item.quantity+1)" class="min-h-10 min-w-10 rounded-md border border-kofi-line">+</button><button type="button" @click="cart.splice(index,1)" class="ml-auto px-2 text-xs text-rose-600">Remove</button></div>
                    </article>
                </template>
            </div>
            <div class="border-t border-kofi-line p-4 pb-[max(1rem,env(safe-area-inset-bottom))]">
                <div class="flex justify-between text-sm text-kofi-muted"><span>Subtotal</span><span x-text="'₱'+subtotal().toFixed(2)"></span></div>
                @if(auth()->user()->role === 'owner')
                    <label class="mt-2 flex items-center justify-between gap-3 text-sm text-kofi-muted"><span>Discount</span><input type="number" x-model.number="discount" min="0" :max="subtotal()" class="w-28 rounded-md border border-kofi-line px-2 py-1.5 text-right text-kofi-ink"></label>
                @endif
                <div class="mt-2 flex justify-between text-lg font-semibold"><span>Total</span><span x-text="'₱'+total().toFixed(2)"></span></div>
                <button type="button" @click="mobileTicketOpen=false;confirmOpen=true" :disabled="cart.length===0" class="mt-3 min-h-12 w-full rounded-lg bg-kofi-green font-semibold text-white disabled:opacity-40">Charge <span x-text="'₱'+total().toFixed(2)"></span></button>
            </div>
        </section>
    </div>

    <div x-show="customOpen" x-cloak class="fixed inset-0 z-40 flex items-center justify-center bg-slate-950/55 p-3">
        <div @click.away="customOpen=false" class="max-h-[92vh] w-full max-w-lg overflow-y-auto rounded-xl bg-white p-5 shadow-2xl sm:p-6">
            <div class="flex items-start justify-between gap-3">
                <div><p class="text-xs uppercase tracking-wide text-kofi-muted">Customize item</p><h2 class="mt-1 text-xl font-semibold" x-text="draft.product?.name"></h2></div>
                <button type="button" @click="customOpen=false" class="kofi-icon-button text-xl text-kofi-muted" aria-label="Close customization">×</button>
            </div>
            <div class="mt-5">
                <p class="mb-2 text-sm font-semibold">Size</p>
                <div class="grid grid-cols-3 gap-2">
                    <template x-for="cup in draft.product?.cup_sizes||[]" :key="cup.id">
                        <button type="button" @click="draft.cup=cup" :class="draft.cup?.id===cup.id?'border-kofi-green bg-kofi-green-soft text-kofi-green-dark':''" class="min-h-12 rounded-lg border border-kofi-line px-2 text-sm" x-text="cup.name"></button>
                    </template>
                </div>
            </div>
            <div class="mt-4">
                <p class="mb-2 text-sm font-semibold">Add-ons</p>
                <div class="grid grid-cols-2 gap-2">
                    <template x-for="addon in draft.product?.addons||[]" :key="addon.id">
                        <button type="button" @click="toggleAddon(addon)" :class="draft.addons.some(a=>a.id===addon.id)?'border-kofi-green bg-kofi-green-soft text-kofi-green-dark':''" class="min-h-12 rounded-lg border border-kofi-line p-2 text-left text-xs sm:text-sm" x-text="addon.name+' · ₱'+Number(addon.selling_price).toFixed(2)"></button>
                    </template>
                </div>
            </div>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <label class="text-xs font-medium text-kofi-muted">Sugar
                    <select x-model="draft.sugar" class="mt-1 min-h-11 w-full rounded-lg border border-kofi-line px-3 text-sm text-kofi-ink"><option>100%</option><option>75%</option><option>50%</option><option>25%</option><option>0%</option></select>
                </label>
                <label class="text-xs font-medium text-kofi-muted">Ice
                    <select x-model="draft.ice" class="mt-1 min-h-11 w-full rounded-lg border border-kofi-line px-3 text-sm text-kofi-ink"><option>Normal Ice</option><option>No Ice</option><option>Less Ice</option><option>Extra Ice</option></select>
                </label>
            </div>
            <textarea x-model="draft.instructions" placeholder="Special instructions (optional)" class="mt-4 min-h-20 w-full rounded-lg border border-kofi-line p-3 text-sm"></textarea>
            <div class="mt-4 flex gap-3">
                <button type="button" @click="customOpen=false" class="min-h-12 flex-1 rounded-lg border border-kofi-line">Cancel</button>
                <button type="button" @click="addToCart()" class="min-h-12 flex-1 rounded-lg bg-kofi-green font-semibold text-white hover:bg-kofi-green-dark">Add to Ticket</button>
            </div>
        </div>
    </div>

    <div x-show="confirmOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/55 p-3">
        <div class="w-full max-w-md rounded-xl bg-white p-5 shadow-2xl sm:p-6">
            <h2 class="text-xl font-semibold">Confirm transaction</h2>
            <p class="mt-2 text-sm text-kofi-muted">Review the ticket and payment before charging.</p>
            <div class="mt-4 max-h-36 space-y-2 overflow-y-auto border-y border-kofi-line py-3 text-sm">
                <template x-for="(item,index) in cart" :key="index"><div class="flex justify-between gap-3"><span x-text="item.quantity+' × '+item.product.name+(item.product.category?.name==='Add On'?'':' ('+item.cup.name+')')"></span><b x-text="'₱'+lineTotal(item).toFixed(2)"></b></div></template>
            </div>
            <div class="mt-3 flex justify-between font-semibold"><span>Total</span><span x-text="'₱'+total().toFixed(2)"></span></div>
            <label class="mt-4 block text-sm font-medium">Payment method
                <select x-model="paymentMethod" class="mt-1 min-h-11 w-full rounded-lg border border-kofi-line px-3"><option value="cash">Cash</option><option value="gcash">GCash</option></select>
            </label>
            <template x-if="paymentMethod==='cash'">
                <label class="mt-3 block text-sm font-medium">Cash received
                    <input type="number" x-model.number="amountReceived" :placeholder="total().toFixed(2)" min="0" step="0.01" class="mt-1 min-h-11 w-full rounded-lg border border-kofi-line px-3">
                    <span class="mt-1 block text-xs text-kofi-muted" x-show="amountReceived!==null && Number(amountReceived)>=total()" x-text="'Change ₱'+(Number(amountReceived)-total()).toFixed(2)"></span>
                </label>
            </template>
            <template x-if="paymentMethod==='gcash'"><input type="text" x-model="paymentReference" placeholder="GCash payment reference" class="mt-3 min-h-11 w-full rounded-lg border border-kofi-line px-3"></template>
            <div class="mt-5 flex gap-3">
                <button type="button" @click="confirmOpen=false" class="min-h-12 flex-1 rounded-lg border border-kofi-line">Cancel</button>
                <button type="button" @click="submit()" :disabled="processing" class="min-h-12 flex-1 rounded-lg bg-kofi-green font-semibold text-white hover:bg-kofi-green-dark disabled:opacity-50" x-text="processing?'Processing…':'Confirm charge'"></button>
            </div>
        </div>
    </div>
</div>

<script>
function posScreen() {
    return {
        category: @json($categories->first()?->id ?? 'all'),
        search: '',
        products: @json($products),
        cart: [],
        mobileTicketOpen: false,
        discount: 0,
        customOpen: false,
        confirmOpen: false,
        processing: false,
        paymentMethod: 'cash',
        amountReceived: null,
        paymentReference: '',
        draft: { product: null, cup: null, addons: [], sugar: '100%', ice: 'Normal Ice', instructions: '' },
        visibleProducts() {
            const query = this.search.trim().toLowerCase();
            return this.products.filter(product =>
                (this.category === 'all' || product.category_id == this.category) &&
                (!query || product.name.toLowerCase().includes(query) || product.sku.toLowerCase().includes(query))
            );
        },
        activeCategoryName() {
            if (this.category === 'all') return 'Sales';
            return @json($categories->pluck('name', 'id'))[this.category] || 'Items';
        },
        openProduct(product) {
            const isStandaloneAddon = product.category?.name === 'Add On';
            this.draft = {
                product,
                cup: product.cup_sizes[0] || null,
                addons: [],
                sugar: isStandaloneAddon ? null : '100%',
                ice: isStandaloneAddon ? null : 'Normal Ice',
                instructions: '',
            };
            if (isStandaloneAddon) {
                this.addToCart();
                return;
            }
            this.customOpen = true;
        },
        toggleAddon(addon) {
            const index = this.draft.addons.findIndex(item => item.id === addon.id);
            if (index >= 0) this.draft.addons.splice(index, 1);
            else this.draft.addons.push(addon);
        },
        addToCart() {
            if (!this.draft.cup) return;
            this.cart.push({ ...this.draft, addons: [...this.draft.addons], quantity: 1 });
            this.customOpen = false;
        },
        clearCart() {
            if (this.cart.length && confirm('Clear all items from this ticket?')) this.cart = [];
        },
        lineTotal(item) {
            return ((Number(item.product.base_price) + Number(item.cup.price_adjustment)) +
                item.addons.reduce((sum, addon) => sum + Number(addon.selling_price), 0)) * item.quantity;
        },
        subtotal() { return this.cart.reduce((sum, item) => sum + this.lineTotal(item), 0); },
        total() { return Math.max(0, this.subtotal() - Number(this.discount || 0)); },
        async submit() {
            if (this.processing || this.cart.length === 0) return;
            this.processing = true;
            const payload = {
                discount: this.discount || 0,
                payment: {
                    method: this.paymentMethod,
                    amount_received: this.amountReceived ?? this.total(),
                    reference: this.paymentReference,
                },
                items: this.cart.map(item => ({
                    product_id: item.product.id,
                    cup_size_id: item.cup.id,
                    quantity: item.quantity,
                    addon_ids: item.addons.map(addon => addon.id),
                    sugar_level: item.sugar,
                    ice_level: item.ice,
                    special_instructions: item.instructions,
                })),
            };
            try {
                const response = await fetch('{{ route('pos.checkout') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
                let result;
                try {
                    result = await response.json();
                } catch {
                    throw new Error('The server returned an unreadable response.');
                }
                if (!response.ok) {
                    throw new Error(Object.values(result.errors || { error: [result.message || 'Unable to complete this transaction.'] }).flat().join(' '));
                }
                window.location.href = @json(route('receipts.show', ['order' => '__ORDER_ID__'])).replace('__ORDER_ID__', result.order.id);
            } catch (error) {
                alert(error.message || 'Unable to complete this transaction.');
            } finally {
                this.processing = false;
            }
        },
    };
}
</script>
@endsection
