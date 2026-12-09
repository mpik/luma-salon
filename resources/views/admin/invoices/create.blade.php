<x-admin-layout title="Checkout">
    <x-page-header title="Checkout" :subtitle="$booking->customer->name.' · '.$booking->start_at->format('D, M j g:i A').' with '.$booking->staff->name" />
    <x-errors />
    <form method="POST" action="{{ route('admin.invoices.store', $booking) }}"
          x-data="{
            items: {{ Js::from($booking->items->map(fn ($i) => ['service_id' => $i->service_id, 'description' => $i->service_name, 'unit_price' => (float) $i->price, 'qty' => 1])) }},
            discountType: 'amount', discountValue: 0, taxRate: {{ $taxRate }},
            payments: [{ method: 'card', amount: 0, reference: '' }],
            get subtotal() { return this.items.reduce((s, i) => s + i.unit_price * i.qty, 0) },
            get discount() { const v = Number(this.discountValue) || 0; return this.discountType === 'percent' ? this.subtotal * Math.min(v, 100) / 100 : Math.min(v, this.subtotal) },
            get tax() { return (this.subtotal - this.discount) * this.taxRate / 100 },
            get total() { return Math.round((this.subtotal - this.discount + this.tax) * 100) / 100 },
            get paid() { return this.payments.reduce((s, p) => s + (Number(p.amount) || 0), 0) },
            get balance() { return Math.round((this.total - this.paid) * 100) / 100 },
            fmt(v) { return '{{ \App\Models\Setting::get('currency_symbol') }}' + Number(v).toFixed(2) },
          }" x-init="payments[0].amount = total" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @csrf
        <div class="space-y-6 lg:col-span-2">
            <div class="card p-6">
                <h2 class="mb-4 font-semibold">Items</h2>
                <div class="space-y-3">
                    <template x-for="(item, i) in items" :key="i">
                        <div class="grid grid-cols-12 items-center gap-2">
                            <input type="hidden" :name="`items[${i}][service_id]`" :value="item.service_id ?? ''">
                            <input :name="`items[${i}][description]`" x-model="item.description" class="input col-span-6" required>
                            <input :name="`items[${i}][qty]`" x-model.number="item.qty" type="number" min="1" class="input col-span-2" required>
                            <input :name="`items[${i}][unit_price]`" x-model.number="item.unit_price" type="number" step="0.01" min="0" class="input col-span-3" required>
                            <button type="button" @click="items.splice(i, 1)" x-show="items.length > 1" class="col-span-1 text-zinc-500 hover:text-rose-600"><x-icon name="x" class="size-4" /></button>
                        </div>
                    </template>
                </div>
                <button type="button" @click="items.push({ service_id: null, description: 'Retail product', unit_price: 0, qty: 1 })" class="mt-3 text-sm font-medium text-brand-600 hover:underline">+ Add product or extra</button>
            </div>
            <div class="card p-6">
                <h2 class="mb-4 font-semibold">Payment</h2>
                <div class="space-y-3">
                    <template x-for="(p, i) in payments" :key="i">
                        <div class="grid grid-cols-12 gap-2">
                            <select :name="`payments[${i}][method]`" x-model="p.method" class="input col-span-4">
                                @foreach (\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                            <input :name="`payments[${i}][amount]`" x-model.number="p.amount" type="number" step="0.01" min="0.01" class="input col-span-3">
                            <input :name="`payments[${i}][reference]`" x-model="p.reference" placeholder="Reference (optional)" class="input col-span-4">
                            <button type="button" @click="payments.splice(i, 1)" class="col-span-1 text-zinc-500 hover:text-rose-600"><x-icon name="x" class="size-4" /></button>
                        </div>
                    </template>
                </div>
                <button type="button" @click="payments.push({ method: 'cash', amount: Math.max(balance, 0), reference: '' })" class="mt-3 text-sm font-medium text-brand-600 hover:underline">+ Split payment</button>
                <p class="mt-3 text-xs text-zinc-500">Leave the balance unpaid to settle later (invoice stays "unpaid").</p>
            </div>
        </div>
        <div class="card h-fit p-6 text-sm">
            <h2 class="mb-4 font-semibold">Summary</h2>
            <div class="space-y-2">
                <div class="flex justify-between"><span>Subtotal</span><span class="tabular-nums" x-text="fmt(subtotal)"></span></div>
                <div class="flex items-center justify-between gap-2">
                    <span>Discount</span>
                    <div class="flex gap-1">
                        <input name="discount_value" x-model.number="discountValue" type="number" step="0.01" min="0" class="input w-20 py-1 text-right">
                        <select name="discount_type" x-model="discountType" class="input w-16 py-1"><option value="amount">$</option><option value="percent">%</option></select>
                    </div>
                </div>
                <div class="flex justify-between text-zinc-500" x-show="discount > 0"><span></span><span class="tabular-nums" x-text="'-' + fmt(discount)"></span></div>
                <div class="flex justify-between" x-show="taxRate > 0"><span>Tax ({{ $taxRate }}%)</span><span class="tabular-nums" x-text="fmt(tax)"></span></div>
                <div class="flex justify-between border-t border-zinc-100 pt-3 text-base font-semibold"><span>Total</span><span class="tabular-nums" x-text="fmt(total)"></span></div>
                <div class="flex justify-between"><span>Paying now</span><span class="tabular-nums" x-text="fmt(paid)"></span></div>
                <div class="flex justify-between font-medium" :class="balance > 0 ? 'text-amber-700' : (balance < 0 ? 'text-rose-600' : 'text-emerald-700')"><span x-text="balance < 0 ? 'Overpaid' : 'Balance'"></span><span class="tabular-nums" x-text="fmt(Math.abs(balance))"></span></div>
            </div>
            <button class="btn-primary mt-6 w-full py-3" :disabled="balance < 0">Complete checkout</button>
        </div>
    </form>
</x-admin-layout>
