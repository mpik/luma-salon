@php $canFrontDesk = auth()->user()->hasRole('owner', 'receptionist'); $open = in_array($booking->status, ['pending', 'confirmed']); @endphp
<x-admin-layout :title="'Booking '.$booking->booking_code">
    <x-page-header :title="$booking->customer->name" :subtitle="'Booking '.$booking->booking_code.' · created '.$booking->created_at->format('M j, Y g:i A').' via '.str_replace('_', '-', $booking->source).($booking->creator ? ' by '.$booking->creator->name : '')">
        <x-slot:actions>
            <x-badge :color="$booking->statusColor()" class="px-3 py-1 text-sm">{{ ucfirst(str_replace('_', '-', $booking->status)) }}</x-badge>
            @if ($canFrontDesk && $booking->status !== 'cancelled')
                @if ($booking->invoice)
                    <a href="{{ route('admin.invoices.show', $booking->invoice) }}" class="btn-secondary"><x-icon name="receipt" class="size-4" /> {{ $booking->invoice->invoice_no }}</a>
                @elseif ($booking->status !== 'no_show')
                    <a href="{{ route('admin.invoices.create', $booking) }}" class="btn-primary"><x-icon name="receipt" class="size-4" /> Checkout</a>
                @endif
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card p-6">
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <div><div class="text-xs font-medium text-zinc-500 uppercase">Date</div><div class="mt-1 font-semibold">{{ $booking->start_at->format('D, M j, Y') }}</div></div>
                    <div><div class="text-xs font-medium text-zinc-500 uppercase">Time</div><div class="mt-1 font-semibold">{{ $booking->start_at->format('g:i A') }} – {{ $booking->end_at->format('g:i A') }}</div></div>
                    <div><div class="text-xs font-medium text-zinc-500 uppercase">Stylist</div><div class="mt-1 flex items-center gap-2 font-semibold"><span class="size-2.5 rounded-full" style="background: {{ $booking->staff->calendar_color }}"></span>{{ $booking->staff->name }}</div></div>
                </div>
                <table class="mt-6 w-full text-sm">
                    <tbody class="divide-y divide-zinc-100">
                        @foreach ($booking->items as $item)
                            <tr><td class="py-2">{{ $item->service_name }}</td><td class="py-2 text-zinc-500">{{ minutes_label($item->duration_min) }}</td><td class="py-2 text-right tabular-nums">{{ money($item->price) }}</td></tr>
                        @endforeach
                        <tr class="font-semibold"><td class="pt-3">Total</td><td></td><td class="pt-3 text-right tabular-nums">{{ money($booking->total()) }}</td></tr>
                    </tbody>
                </table>
                @if ($booking->customer_note)
                    <div class="mt-6 rounded-lg bg-amber-50 p-3 text-sm text-amber-900"><span class="font-medium">Customer note:</span> {{ $booking->customer_note }}</div>
                @endif
                @if ($booking->status === 'cancelled')
                    <div class="mt-6 rounded-lg bg-zinc-100 p-3 text-sm text-zinc-700">Cancelled {{ $booking->cancelled_at?->format('M j, g:i A') }}. {{ $booking->cancel_reason }}</div>
                @endif
            </div>

            @if ($open || $booking->status === 'no_show')
                <div class="card flex flex-wrap items-center gap-2 p-4">
                    <span class="mr-2 text-sm font-medium text-zinc-600">Actions</span>
                    @if ($booking->status === 'pending')
                        <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="confirmed"><button class="btn-primary btn-sm"><x-icon name="check" class="size-4" /> Confirm</button></form>
                    @endif
                    @if ($open)
                        <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="completed"><button class="btn-secondary btn-sm">Mark completed</button></form>
                        <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="no_show"><button class="btn-secondary btn-sm">No-show</button></form>
                        @if ($canFrontDesk)
                            <a href="{{ route('admin.bookings.reschedule', $booking) }}" class="btn-secondary btn-sm"><x-icon name="calendar" class="size-4" /> Reschedule</a>
                        @endif
                        <form method="POST" action="{{ route('admin.bookings.status', $booking) }}" x-data="{ open: false }" class="flex items-center gap-2">
                            @csrf @method('PATCH')<input type="hidden" name="status" value="cancelled">
                            <button type="button" x-show="!open" @click="open = true" class="btn-sm btn text-rose-600 hover:bg-rose-50">Cancel booking</button>
                            <input x-show="open" x-cloak name="reason" placeholder="Reason" class="input w-48 py-1.5 text-xs">
                            <button x-show="open" x-cloak class="btn-danger btn-sm">Confirm cancel</button>
                        </form>
                    @endif
                    @if ($booking->status === 'no_show')
                        <form method="POST" action="{{ route('admin.bookings.status', $booking) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="confirmed"><button class="btn-secondary btn-sm">Undo no-show</button></form>
                    @endif
                </div>
            @endif

            <div class="card p-6">
                <h2 class="mb-4 font-semibold">Activity</h2>
                <ol class="space-y-3 text-sm">
                    @foreach ($log as $entry)
                        <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-zinc-300"></span>
                            <div><span class="font-medium">{{ $entry->user?->name ?? 'Customer' }}</span> <span class="text-zinc-600">{{ str_replace('_', ' ', $entry->action) }}@if (isset($entry->details['to'])) → {{ is_string($entry->details['to']) && strlen($entry->details['to']) > 12 ? \Carbon\Carbon::parse($entry->details['to'])->format('M j, g:i A') : str_replace('_', '-', $entry->details['to']) }}@endif</span>
                                <div class="text-xs text-zinc-500">{{ $entry->created_at->format('M j, Y g:i A') }}</div></div></li>
                    @endforeach
                    <li class="flex gap-3"><span class="mt-1.5 size-2 shrink-0 rounded-full bg-brand-400"></span><div><span class="font-medium">Booked</span> <span class="text-zinc-600">via {{ str_replace('_', '-', $booking->source) }}</span><div class="text-xs text-zinc-500">{{ $booking->created_at->format('M j, Y g:i A') }}</div></div></li>
                </ol>
            </div>
        </div>

        <div class="space-y-6">
            <div class="card p-6 text-sm">
                <h2 class="mb-3 font-semibold">Customer</h2>
                <div class="space-y-2 text-zinc-600">
                    <div class="flex items-center gap-2"><x-icon name="phone" class="size-4 text-zinc-500" /> {{ $booking->customer->phone }}</div>
                    @if ($booking->customer->email)<div class="flex items-center gap-2"><x-icon name="mail" class="size-4 text-zinc-500" /> {{ $booking->customer->email }}</div>@endif
                </div>
                @if ($booking->customer->notes)<div class="mt-3 rounded-lg bg-zinc-50 p-3 text-zinc-700">{{ $booking->customer->notes }}</div>@endif
                @if ($canFrontDesk)<a href="{{ route('admin.customers.show', $booking->customer) }}" class="mt-4 inline-block font-medium text-brand-600 hover:underline">Full profile →</a>@endif
            </div>
            <div class="card p-6 text-sm">
                <h2 class="mb-3 font-semibold">Other bookings</h2>
                @forelse ($history as $h)
                    <div class="flex justify-between border-b border-zinc-100 py-2 last:border-0">
                        <div><div>{{ $h->start_at->format('M j, Y') }}</div><div class="text-xs text-zinc-500">{{ $h->items->pluck('service_name')->implode(', ') }}</div></div>
                        <x-badge :color="$h->statusColor()">{{ str_replace('_', '-', $h->status) }}</x-badge>
                    </div>
                @empty
                    <p class="text-zinc-500">First visit 🎉</p>
                @endforelse
            </div>
        </div>
    </div>
</x-admin-layout>
