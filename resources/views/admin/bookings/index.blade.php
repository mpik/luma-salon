<x-admin-layout title="Bookings">
    <x-page-header title="Bookings" subtitle="Search and filter all appointments.">
        <x-slot:actions>
            @unless (auth()->user()->isStylist())
                <a href="{{ route('admin.bookings.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> New booking</a>
            @endunless
        </x-slot:actions>
    </x-page-header>

    <form class="card mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
        <div class="lg:col-span-2"><input name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Code, customer name or phone" class="input"></div>
        <select name="status" class="input"><option value="">All statuses</option>@foreach (\App\Models\Booking::STATUSES as $s)<option value="{{ $s }}" @selected(($filters['status'] ?? '') === $s)>{{ ucfirst(str_replace('_', '-', $s)) }}</option>@endforeach</select>
        @unless (auth()->user()->isStylist())
            <select name="staff" class="input"><option value="">All staff</option>@foreach ($staff as $s)<option value="{{ $s->id }}" @selected(($filters['staff'] ?? '') == $s->id)>{{ $s->name }}</option>@endforeach</select>
        @endunless
        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input" title="From">
        <div class="flex gap-2"><input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input" title="To"><button class="btn-secondary"><x-icon name="search" class="size-4" /></button></div>
    </form>

    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>When</th><th>Customer</th><th>Services</th><th>Stylist</th><th>Source</th><th>Total</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($bookings as $b)
                    <tr class="cursor-pointer hover:bg-zinc-50" onclick="location='{{ route('admin.bookings.show', $b) }}'">
                        <td class="whitespace-nowrap"><div class="font-medium text-zinc-900">{{ $b->start_at->format('M j, Y') }}</div><div class="text-xs text-zinc-500">{{ $b->start_at->format('g:i A') }} · {{ $b->booking_code }}</div></td>
                        <td><div class="font-medium text-zinc-900">{{ $b->customer->name }}</div><div class="text-xs text-zinc-500">{{ $b->customer->phone }}</div></td>
                        <td class="max-w-xs truncate">{{ $b->items->pluck('service_name')->implode(', ') }}</td>
                        <td class="whitespace-nowrap"><span class="mr-1.5 inline-block size-2 rounded-full" style="background: {{ $b->staff->calendar_color }}"></span>{{ $b->staff->name }}</td>
                        <td class="text-zinc-500">{{ ucfirst(str_replace('_', '-', $b->source)) }}</td>
                        <td class="tabular-nums">{{ money($b->total()) }}</td>
                        <td><x-badge :color="$b->statusColor()">{{ ucfirst(str_replace('_', '-', $b->status)) }}</x-badge></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-zinc-500">No bookings match your filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $bookings->links() }}</div>
</x-admin-layout>
