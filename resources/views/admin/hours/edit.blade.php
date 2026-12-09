<x-admin-layout title="Opening hours">
    <x-page-header title="Opening hours" subtitle="Regular weekly hours and special closing days." />
    <x-errors />

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.hours.update') }}" class="card p-6 lg:col-span-2">
            @csrf @method('PUT')
            <div class="divide-y divide-zinc-100">
                @foreach (\App\Models\BusinessHour::DAYS as $d => $day)
                    @php $h = $hours[$d] ?? null; @endphp
                    <div class="flex flex-wrap items-center gap-4 py-3" x-data="{ open: {{ $h && ! $h->is_closed ? 'true' : 'false' }} }">
                        <label class="flex w-36 items-center gap-2 text-sm font-medium">
                            <input type="checkbox" name="hours[{{ $d }}][is_open]" value="1" x-model="open" class="rounded border-zinc-300 text-brand-600"> {{ $day }}
                        </label>
                        <div class="flex items-center gap-2" x-show="open">
                            <input type="time" name="hours[{{ $d }}][open]" value="{{ substr($h?->open_time ?? '09:00', 0, 5) }}" class="input w-32">
                            <span class="text-zinc-500">to</span>
                            <input type="time" name="hours[{{ $d }}][close]" value="{{ substr($h?->close_time ?? '18:00', 0, 5) }}" class="input w-32">
                        </div>
                        <x-badge x-show="!open">Closed</x-badge>
                    </div>
                @endforeach
            </div>
            <button class="btn-primary mt-4">Save hours</button>
        </form>

        <div class="card p-6">
            <h2 class="font-semibold">Closed days</h2>
            <p class="mb-4 text-sm text-zinc-500">Holidays or events. No bookings are accepted on these dates.</p>
            <div class="space-y-2">
                @forelse ($holidays as $holiday)
                    <div class="flex items-center justify-between rounded-lg bg-zinc-50 px-3 py-2 text-sm">
                        <div><div class="font-medium">{{ $holiday->closure_date->format('D, M j, Y') }}</div><div class="text-xs text-zinc-500">{{ $holiday->reason }}</div></div>
                        <form method="POST" action="{{ route('admin.closures.destroy', $holiday) }}">@csrf @method('DELETE')<button class="text-zinc-500 hover:text-rose-600"><x-icon name="x" class="size-4" /></button></form>
                    </div>
                @empty
                    <p class="text-sm text-zinc-500">No upcoming closures.</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('admin.closures.store') }}" class="mt-5 space-y-3 border-t border-zinc-100 pt-5">
                @csrf
                <div><label class="label">Date</label><input type="date" name="closure_date" min="{{ today()->toDateString() }}" class="input" required></div>
                <div><label class="label">Reason</label><input name="reason" class="input" placeholder="Christmas Day"></div>
                <button class="btn-secondary w-full">Add closed day</button>
            </form>
        </div>
    </div>
</x-admin-layout>
