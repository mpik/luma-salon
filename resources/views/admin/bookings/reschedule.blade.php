<x-admin-layout title="Reschedule">
    <x-page-header title="Reschedule {{ $booking->booking_code }}" subtitle="{{ $booking->customer->name }} · currently {{ $booking->start_at->format('D, M j \a\t g:i A') }} with {{ $booking->staff->name }}" />
    <div x-data="bookingWizard({{ Js::from([
            'services' => $servicesJson, 'preselected' => $booking->items->pluck('service_id'), 'ignore' => $booking->id,
            'currency' => \App\Models\Setting::get('currency_symbol'), 'isAdmin' => true,
            'endpoints' => ['staff' => route('availability.staff'), 'dates' => route('availability.dates'), 'slots' => route('availability.slots')],
        ]) }})" x-init="staffId = {{ $booking->staff_id }}; goToStaff().then(() => chooseStaff({{ $booking->staff_id }}))" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-4 lg:col-span-2">
            <div class="card flex flex-wrap items-center gap-3 p-4 text-sm">
                <span class="text-zinc-500">Stylist:</span>
                <button type="button" @click="chooseStaff(null)" class="rounded-full border px-3 py-1" :class="!staffId ? 'border-brand-600 bg-brand-50 text-brand-700' : 'border-zinc-200'">Any</button>
                <template x-for="s in staffList" :key="s.id">
                    <button type="button" @click="chooseStaff(s.id)" class="rounded-full border px-3 py-1" :class="staffId === s.id ? 'border-brand-600 bg-brand-50 text-brand-700' : 'border-zinc-200'" x-text="s.name"></button>
                </template>
            </div>
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="card p-4">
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
                <div class="grid grid-cols-3 content-start gap-2">
                    <template x-for="s in slots" :key="s.time">
                        <button type="button" @click="time = s.time" class="rounded-lg border py-2 text-sm font-medium" :class="time === s.time ? 'border-brand-600 bg-brand-600 text-white' : 'border-zinc-200 bg-white hover:border-brand-400'" x-text="s.label"></button>
                    </template>
                    <p x-show="!date" class="col-span-3 text-sm text-zinc-500">Pick a date.</p>
                </div>
            </div>
        </div>
        <form method="POST" action="{{ route('admin.bookings.reschedule.update', $booking) }}" class="card h-fit space-y-3 p-5 text-sm">
            @csrf @method('PUT')
            <input type="hidden" name="staff_id" :value="staffId ?? ''"><input type="hidden" name="date" :value="date"><input type="hidden" name="time" :value="time">
            <div class="font-semibold">New time</div>
            <div x-text="date ? dateLabel + (time ? ', ' + timeLabel : '') : 'Not selected'" class="text-zinc-600"></div>
            <button class="btn-primary w-full" :disabled="!time">Move booking</button>
            <a href="{{ route('admin.bookings.show', $booking) }}" class="btn-secondary w-full">Cancel</a>
            <p class="text-xs text-zinc-500">The customer gets an email with the new time.</p>
        </form>
    </div>
</x-admin-layout>
