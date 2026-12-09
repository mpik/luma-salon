<x-admin-layout :title="$customer->name">
    <x-page-header :title="$customer->name" :subtitle="'Customer since '.$customer->created_at->format('F Y')" />
    <x-errors />
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([['Total spent', money($spent)], ['Visits', (int) $stats->visits], ['Favorite service', $favorite->service_name ?? '—'], ['No-shows / cancels', (int) $stats->no_shows.' / '.(int) $stats->cancellations]] as [$label, $value])
            <div class="card p-5"><div class="text-sm text-zinc-500">{{ $label }}</div><div class="mt-1 truncate text-xl font-semibold">{{ $value }}</div></div>
        @endforeach
    </div>
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card overflow-x-auto lg:col-span-2">
            <div class="border-b border-zinc-100 px-5 py-3 font-semibold">Booking history</div>
            <table class="table-base">
                <thead><tr><th>Date</th><th>Services</th><th>Stylist</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($customer->bookings as $b)
                        <tr class="cursor-pointer hover:bg-zinc-50" onclick="location='{{ route('admin.bookings.show', $b) }}'">
                            <td class="whitespace-nowrap">{{ $b->start_at->format('M j, Y g:i A') }}</td>
                            <td class="max-w-xs truncate">{{ $b->items->pluck('service_name')->implode(', ') }}</td>
                            <td>{{ $b->staff->name }}</td>
                            <td class="tabular-nums">{{ money($b->invoice?->total ?? $b->total()) }}</td>
                            <td><x-badge :color="$b->statusColor()">{{ str_replace('_', '-', $b->status) }}</x-badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <form method="POST" action="{{ route('admin.customers.update', $customer) }}" class="card h-fit space-y-4 p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold">Details</h2>
            <div><label class="label">Name</label><input name="name" value="{{ old('name', $customer->name) }}" class="input"></div>
            <div><label class="label">Phone</label><input name="phone" value="{{ old('phone', $customer->phone) }}" class="input"></div>
            <div><label class="label">Email</label><input name="email" value="{{ old('email', $customer->email) }}" class="input"></div>
            <div><label class="label">Notes (allergies, preferences)</label><textarea name="notes" rows="4" class="input">{{ old('notes', $customer->notes) }}</textarea></div>
            <button class="btn-primary w-full">Save</button>
        </form>
    </div>
</x-admin-layout>
