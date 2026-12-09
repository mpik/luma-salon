@php $s = fn ($k) => \App\Models\Setting::get($k); @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->invoice_no }}</title>
    @vite(['resources/css/app.css'])
    <style>@media print { .no-print { display: none } body { background: #fff } @page { margin: 16mm } }</style>
</head>
<body class="bg-zinc-100 font-sans text-zinc-900">
<div class="no-print mx-auto flex max-w-3xl justify-end gap-2 px-4 pt-6">
    <button onclick="window.print()" class="btn-primary">Print / Save as PDF</button>
</div>
<div class="mx-auto my-6 max-w-3xl bg-white p-12 shadow-sm print:my-0 print:shadow-none">
    <div class="flex items-start justify-between">
        <div>
            <div class="font-display text-2xl font-semibold">{{ $s('salon_name') }}</div>
            <div class="mt-1 text-sm text-zinc-500">{{ $s('address') }}<br>{{ $s('phone') }} · {{ $s('email') }}</div>
        </div>
        <div class="text-right">
            <div class="text-sm font-semibold tracking-widest text-zinc-500 uppercase">Invoice</div>
            <div class="mt-1 text-lg font-semibold">{{ $invoice->invoice_no }}</div>
            <div class="text-sm text-zinc-500">{{ $invoice->issued_at->format('F j, Y') }}</div>
        </div>
    </div>
    <div class="mt-10 grid grid-cols-2 gap-6 text-sm">
        <div><div class="text-xs font-semibold text-zinc-500 uppercase">Billed to</div><div class="mt-1 font-medium">{{ $invoice->customer->name }}</div><div class="text-zinc-500">{{ $invoice->customer->phone }}<br>{{ $invoice->customer->email }}</div></div>
        @if ($invoice->booking)
            <div><div class="text-xs font-semibold text-zinc-500 uppercase">Appointment</div><div class="mt-1">{{ $invoice->booking->start_at->format('M j, Y g:i A') }}</div><div class="text-zinc-500">with {{ $invoice->booking->staff->name }} · {{ $invoice->booking->booking_code }}</div></div>
        @endif
    </div>
    <table class="mt-10 w-full text-sm">
        <thead><tr class="border-b-2 border-zinc-900 text-left"><th class="py-2">Description</th><th class="py-2 text-right">Qty</th><th class="py-2 text-right">Price</th><th class="py-2 text-right">Amount</th></tr></thead>
        <tbody>
            @foreach ($invoice->items as $item)
                <tr class="border-b border-zinc-100"><td class="py-3">{{ $item->description }}</td><td class="py-3 text-right">{{ $item->qty }}</td><td class="py-3 text-right">{{ money($item->unit_price) }}</td><td class="py-3 text-right">{{ money($item->line_total) }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <div class="mt-6 ml-auto w-64 space-y-1 text-sm">
        <div class="flex justify-between"><span class="text-zinc-500">Subtotal</span><span>{{ money($invoice->subtotal) }}</span></div>
        @if ($invoice->discount > 0)<div class="flex justify-between"><span class="text-zinc-500">Discount</span><span>-{{ money($invoice->discount) }}</span></div>@endif
        @if ($invoice->tax > 0)<div class="flex justify-between"><span class="text-zinc-500">Tax</span><span>{{ money($invoice->tax) }}</span></div>@endif
        <div class="flex justify-between border-t border-zinc-900 pt-2 text-base font-semibold"><span>Total</span><span>{{ money($invoice->total) }}</span></div>
        @foreach ($invoice->payments as $p)
            <div class="flex justify-between text-zinc-500"><span>Paid · {{ \App\Models\Payment::METHODS[$p->method] }}</span><span>{{ money($p->amount) }}</span></div>
        @endforeach
        <div class="flex justify-between font-medium"><span>Balance</span><span>{{ money($invoice->total - $invoice->amountPaid()) }}</span></div>
    </div>
    @if ($invoice->status === 'void')<div class="mt-8 text-center text-2xl font-bold tracking-widest text-rose-500 uppercase">Void</div>@endif
    <p class="mt-16 text-center text-sm text-zinc-500">Thank you for visiting {{ $s('salon_name') }}!</p>
</div>
</body>
</html>
