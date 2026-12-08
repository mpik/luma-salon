<x-site-layout title="Your booking">
    <section class="mx-auto max-w-3xl px-5 py-12">
        @if (session('just_booked'))
            <div class="mb-8 rounded-2xl bg-emerald-600 p-6 text-white">
                <div class="flex items-center gap-3 text-xl font-semibold"><x-icon name="check" class="size-7" /> You're booked!</div>
                <p class="mt-2 text-emerald-50">We've emailed the details to {{ $booking->customer->email }}. Bookmark this page to manage your appointment.</p>
            </div>
        @endif
        @if (session('success'))<div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>@endif
        @if (session('error'))<div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>@endif

        <div class="rounded-3xl bg-white p-8 ring-1 ring-zinc-900/5">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="text-sm text-zinc-500">Booking {{ $booking->booking_code }}</div>
                    <h1 class="mt-1 font-display text-3xl font-semibold">{{ $booking->start_at->format('l, F j') }}</h1>
                    <div class="mt-1 text-lg text-zinc-600">{{ $booking->start_at->format('g:i A') }} with {{ $booking->staff->name }}</div>
                </div>
                <x-badge :color="$booking->statusColor()" class="px-3 py-1 text-sm">{{ ucfirst(str_replace('_', '-', $booking->status)) }}</x-badge>
            </div>
            <ul class="mt-8 divide-y divide-zinc-100 border-y border-zinc-100 text-sm">
                @foreach ($booking->items as $item)
                    <li class="flex justify-between py-3"><span>{{ $item->service_name }} <span class="text-zinc-400">· {{ minutes_label($item->duration_min) }}</span></span><span class="tabular-nums">{{ money($item->price) }}</span></li>
                @endforeach
                <li class="flex justify-between py-3 font-semibold"><span>Total (pay at the salon)</span><span class="tabular-nums">{{ money($booking->total()) }}</span></li>
            </ul>
            <div class="mt-6 flex items-start gap-3 text-sm text-zinc-600"><x-icon name="map-pin" class="size-5 shrink-0 text-zinc-400" /> {{ \App\Models\Setting::get('address') }}</div>

            @if ($canChange)
                <div class="mt-8 border-t border-zinc-100 pt-8" x-data="{ mode: null }">
                    <div class="flex flex-wrap gap-3">
                        <button @click="mode = 'reschedule'" class="btn-primary rounded-full px-6">Reschedule</button>
                        <button @click="mode = 'cancel'" class="btn-secondary rounded-full px-6">Cancel appointment</button>
                    </div>
                    <p class="mt-3 text-xs text-zinc-500">Changes are possible online until {{ $limit }} hours before your appointment.</p>

                    <form x-show="mode === 'cancel'" x-cloak method="POST" action="{{ route('booking.cancel', $booking->manage_token) }}" class="mt-6 space-y-3 rounded-xl bg-zinc-50 p-5">
                        @csrf
                        <label class="label">Reason (optional)</label>
                        <input name="reason" class="input" placeholder="Let us know why">
                        <button class="btn-danger">Yes, cancel my appointment</button>
                    </form>

                    <div x-show="mode === 'reschedule'" x-cloak class="mt-6"
                         x-data="bookingWizard({{ Js::from([
                            'services' => $booking->items->map(fn ($i) => ['id' => $i->service_id, 'name' => $i->service_name, 'price' => $i->price, 'duration' => $i->duration_min]),
                            'preselected' => $booking->items->pluck('service_id'),
                            'endpoints' => ['staff' => route('availability.staff'), 'dates' => route('availability.dates'), 'slots' => route('availability.slots')],
                         ]) }})" x-init="staffId = {{ $booking->staff_id }}" x-effect="if (mode === 'reschedule' && !Object.keys(dates).length) loadDates()">
                        <div class="grid gap-6 md:grid-cols-2">
                            <div class="rounded-xl border border-zinc-200 p-4">
                                <div class="mb-3 flex items-center justify-between">
                                    <button type="button" @click="shiftMonth(-1)" :disabled="!canGoBack" class="rounded-lg p-1.5 hover:bg-zinc-100 disabled:opacity-30"><x-icon name="chevron-left" class="size-4" /></button>
                                    <div class="font-semibold" x-text="monthLabel"></div>
                                    <button type="button" @click="shiftMonth(1)" class="rounded-lg p-1.5 hover:bg-zinc-100"><x-icon name="chevron-right" class="size-4" /></button>
                                </div>
                                <div class="grid grid-cols-7 gap-1 text-sm">
                                    <template x-for="(cell, i) in calendarCells" :key="i">
                                        <div><button type="button" x-show="cell" @click="pickDate(cell)" :disabled="!dates[cell]" class="aspect-square w-full rounded-lg font-medium" :class="date === cell ? 'bg-brand-600 text-white' : (dates[cell] ? 'hover:bg-brand-50' : 'text-zinc-300')" x-text="cell ? parseInt(cell.slice(8)) : ''"></button></div>
                                    </template>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('booking.reschedule', $booking->manage_token) }}">
                                @csrf
                                <input type="hidden" name="date" :value="date"><input type="hidden" name="time" :value="time">
                                <div class="grid grid-cols-3 gap-2">
                                    <template x-for="s in slots" :key="s.time">
                                        <button type="button" @click="time = s.time" class="rounded-lg border py-2 text-sm font-medium" :class="time === s.time ? 'border-brand-600 bg-brand-600 text-white' : 'border-zinc-200 hover:border-brand-400'" x-text="s.label"></button>
                                    </template>
                                </div>
                                <p x-show="!date" class="text-sm text-zinc-400">Pick a new date with {{ $booking->staff->name }}.</p>
                                <button x-show="time" class="btn-primary mt-4 w-full">Move to <span x-text="dateLabel + ', ' + timeLabel"></span></button>
                            </form>
                        </div>
                    </div>
                </div>
            @elseif (in_array($booking->status, ['pending', 'confirmed']))
                <p class="mt-8 rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Your appointment is less than {{ $limit }} hours away, so it can't be changed online. Please call us at {{ \App\Models\Setting::get('phone') }}.</p>
            @endif
        </div>
        <p class="mt-6 text-center text-sm text-zinc-500"><a href="{{ route('book') }}" class="font-medium text-brand-600 hover:underline">Book another appointment</a></p>
    </section>
</x-site-layout>
