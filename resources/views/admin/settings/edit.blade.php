@php $s = fn ($k) => old($k, \App\Models\Setting::get($k)); @endphp
<x-admin-layout title="Settings">
    <x-page-header title="Salon settings" subtitle="Business details and booking rules." />
    <x-errors />

    <form method="POST" action="{{ route('admin.settings.update') }}" class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        @csrf @method('PUT')
        <div class="card space-y-5 p-6">
            <h2 class="font-semibold">Business details</h2>
            <div><label class="label">Salon name</label><input name="salon_name" value="{{ $s('salon_name') }}" class="input"></div>
            <div><label class="label">Tagline</label><input name="tagline" value="{{ $s('tagline') }}" class="input"></div>
            <div><label class="label">Address</label><input name="address" value="{{ $s('address') }}" class="input"></div>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div><label class="label">Phone</label><input name="phone" value="{{ $s('phone') }}" class="input"></div>
                <div><label class="label">Email</label><input name="email" type="email" value="{{ $s('email') }}" class="input"></div>
                <div><label class="label">Currency symbol</label><input name="currency_symbol" value="{{ $s('currency_symbol') }}" class="input"></div>
                <div><label class="label">Sales tax (%)</label><input name="tax_rate" type="number" step="0.01" value="{{ $s('tax_rate') }}" class="input"></div>
            </div>
        </div>
        <div class="card space-y-5 p-6">
            <h2 class="font-semibold">Booking rules</h2>
            <div>
                <label class="label">Time slot interval</label>
                <select name="slot_interval_min" class="input">
                    @foreach ([10, 15, 20, 30, 60] as $m)<option value="{{ $m }}" @selected($s('slot_interval_min') == $m)>Every {{ $m }} minutes</option>@endforeach
                </select>
            </div>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div><label class="label">Minimum notice (minutes)</label><input name="min_lead_time_min" type="number" value="{{ $s('min_lead_time_min') }}" class="input"></div>
                <div><label class="label">Book up to (days ahead)</label><input name="max_advance_days" type="number" value="{{ $s('max_advance_days') }}" class="input"></div>
                <div class="sm:col-span-2"><label class="label">Free cancellation until (hours before)</label><input name="cancel_limit_hours" type="number" value="{{ $s('cancel_limit_hours') }}" class="input">
                    <p class="mt-1 text-xs text-zinc-500">After this, customers must call the salon to change their booking.</p></div>
            </div>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="auto_confirm" value="1" @checked($s('auto_confirm') == '1') class="mt-0.5 rounded border-zinc-300 text-brand-600">
                <span>Auto-confirm online bookings<br><span class="text-zinc-500">Turn off to review each online booking first (status "pending").</span></span>
            </label>
        </div>
        <div class="lg:col-span-2"><button class="btn-primary">Save settings</button></div>
    </form>
</x-admin-layout>
