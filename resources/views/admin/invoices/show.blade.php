@php $balance = round($invoice->total - $invoice->amountPaid(), 2); @endphp
<x-admin-layout :title="$invoice->invoice_no">
    <x-page-header :title="'Invoice '.$invoice->invoice_no" :subtitle="$invoice->customer->name.' · '.$invoice->issued_at->format('M j, Y g:i A').' · cashier '.$invoice->cashier->name">
        <x-slot:actions>
            <x-badge :color="['paid' => 'emerald', 'unpaid' => 'amber', 'void' => 'zinc'][$invoice->status]" class="px-3 py-1 text-sm">{{ ucfirst($invoice->status) }}</x-badge>
            <a href="{{ route('admin.invoices.print', $invoice) }}" target="_blank" class="btn-secondary"><x-icon name="printer" class="size-4" /> Print / PDF</a>
            @if ($invoice->booking)<a href="{{ route('admin.bookings.show', $invoice->booking) }}" class="btn-secondary">View booking</a>@endif
        </x-slot:actions>
    </x-page-header>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card overflow-x-auto lg:col-span-2">
            <table class="table-base">
                <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Amount</th><th>Commission</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($invoice->items as $item)
                        <tr><td>{{ $item->description }}</td><td>{{ $item->qty }}</td><td class="tabular-nums">{{ money($item->unit_price) }}</td><td class="tabular-nums">{{ money($item->line_total) }}</td><td class="text-xs text-zinc-500">{{ money($item->commission_amount) }} · {{ $item->staff?->name }} ({{ (float) $item->commission_rate }}%)</td></tr>
                    @endforeach
                </tbody>
                <tfoot class="text-sm">
                    <tr><td colspan="3" class="text-right text-zinc-500">Subtotal</td><td class="tabular-nums">{{ money($invoice->subtotal) }}</td><td></td></tr>
                    @if ($invoice->discount > 0)<tr><td colspan="3" class="text-right text-zinc-500">Discount</td><td class="tabular-nums">-{{ money($invoice->discount) }}</td><td></td></tr>@endif
                    @if ($invoice->tax > 0)<tr><td colspan="3" class="text-right text-zinc-500">Tax</td><td class="tabular-nums">{{ money($invoice->tax) }}</td><td></td></tr>@endif
                    <tr class="font-semibold"><td colspan="3" class="text-right">Total</td><td class="tabular-nums">{{ money($invoice->total) }}</td><td></td></tr>
                </tfoot>
            </table>
        </div>
        <div class="space-y-6">
            <div class="card p-6 text-sm">
                <h2 class="mb-3 font-semibold">Payments</h2>
                @forelse ($invoice->payments as $p)
                    <div class="flex justify-between border-b border-zinc-100 py-2 last:border-0"><div>{{ \App\Models\Payment::METHODS[$p->method] }}<div class="text-xs text-zinc-500">{{ $p->paid_at->format('M j, g:i A') }} {{ $p->reference }}</div></div><span class="font-medium tabular-nums">{{ money($p->amount) }}</span></div>
                @empty
                    <p class="text-zinc-500">No payments yet.</p>
                @endforelse
                @if ($invoice->status === 'unpaid')
                    <div class="mt-3 flex justify-between font-semibold text-amber-700"><span>Balance due</span><span>{{ money($balance) }}</span></div>
                    <form method="POST" action="{{ route('admin.invoices.payments.store', $invoice) }}" class="mt-4 space-y-2 border-t border-zinc-100 pt-4">
                        @csrf
                        <select name="method" class="input">@foreach (\App\Models\Payment::METHODS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                        <input name="amount" type="number" step="0.01" value="{{ $balance }}" max="{{ $balance }}" class="input">
                        <button class="btn-primary w-full">Record payment</button>
                    </form>
                @endif
            </div>
            @if (auth()->user()->isOwner() && $invoice->status !== 'void')
                <form method="POST" action="{{ route('admin.invoices.void', $invoice) }}" class="card space-y-2 p-6 text-sm" x-data="{ open: false }">
                    @csrf
                    <button type="button" x-show="!open" @click="open = true" class="text-rose-600 hover:underline">Void this invoice…</button>
                    <div x-show="open" x-cloak class="space-y-2"><input name="reason" placeholder="Reason (required)" class="input" required><button class="btn-danger w-full">Void invoice</button></div>
                </form>
            @endif
        </div>
    </div>
</x-admin-layout>
