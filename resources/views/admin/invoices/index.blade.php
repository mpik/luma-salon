<x-admin-layout title="Invoices">
    <x-page-header title="Invoices & payments" subtitle="Every checkout, with today's takings by payment method." />
    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        <div class="card p-5 lg:col-span-1"><div class="text-sm text-zinc-500">Collected today</div><div class="mt-1 text-2xl font-semibold tabular-nums">{{ money($today->sum()) }}</div></div>
        @foreach (\App\Models\Payment::METHODS as $key => $label)
            <div class="card p-5"><div class="text-sm text-zinc-500">{{ $label }}</div><div class="mt-1 text-lg font-semibold tabular-nums">{{ money($today[$key] ?? 0) }}</div></div>
        @endforeach
    </div>
    <form class="card mb-6 flex flex-wrap gap-3 p-4">
        <input name="q" value="{{ request('q') }}" placeholder="Invoice no. or customer" class="input flex-1">
        <select name="status" class="input w-40" onchange="this.form.submit()"><option value="">All</option>@foreach (['paid', 'unpaid', 'void'] as $s)<option value="{{ $s }}" @selected($status === $s)>{{ ucfirst($s) }}</option>@endforeach</select>
        <button class="btn-secondary"><x-icon name="search" class="size-4" /></button>
    </form>
    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Invoice</th><th>Date</th><th>Customer</th><th>Total</th><th>Paid</th><th>Status</th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @forelse ($invoices as $inv)
                    <tr class="cursor-pointer hover:bg-zinc-50" onclick="location='{{ route('admin.invoices.show', $inv) }}'">
                        <td class="font-medium text-zinc-900">{{ $inv->invoice_no }}</td>
                        <td>{{ $inv->issued_at->format('M j, Y g:i A') }}</td>
                        <td>{{ $inv->customer->name }}</td>
                        <td class="tabular-nums">{{ money($inv->total) }}</td>
                        <td class="tabular-nums">{{ money($inv->amountPaid()) }}</td>
                        <td><x-badge :color="['paid' => 'emerald', 'unpaid' => 'amber', 'void' => 'zinc'][$inv->status]">{{ ucfirst($inv->status) }}</x-badge></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-zinc-400">No invoices yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $invoices->links() }}</div>
</x-admin-layout>
