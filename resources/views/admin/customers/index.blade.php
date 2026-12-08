<x-admin-layout title="Customers">
    <x-page-header title="Customers" :subtitle="number_format($customers->total()).' customers'" />
    <form class="card mb-6 flex gap-3 p-4">
        <input name="q" value="{{ $term }}" placeholder="Search name, phone or email" class="input flex-1">
        <select name="sort" class="input w-48" onchange="this.form.submit()">
            @foreach (['last_visit' => 'Recent visit', 'spent' => 'Top spenders', 'visits' => 'Most visits', 'name' => 'Name A–Z'] as $k => $v)<option value="{{ $k }}" @selected($sort === $k)>{{ $v }}</option>@endforeach
        </select>
        <button class="btn-secondary"><x-icon name="search" class="size-4" /></button>
    </form>
    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Customer</th><th>Visits</th><th>Total spent</th><th>Last visit</th><th>Next booking</th><th>No-shows</th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @foreach ($customers as $c)
                    <tr class="cursor-pointer hover:bg-zinc-50" onclick="location='{{ route('admin.customers.show', $c) }}'">
                        <td><div class="font-medium text-zinc-900">{{ $c->name }}</div><div class="text-xs text-zinc-500">{{ $c->phone }} @if($c->email)· {{ $c->email }}@endif</div></td>
                        <td>{{ (int) $c->visits }}</td>
                        <td class="font-medium tabular-nums">{{ money($c->spent) }}</td>
                        <td class="text-zinc-500">{{ $c->last_visit ? \Carbon\Carbon::parse($c->last_visit)->format('M j, Y') : '—' }}</td>
                        <td>{{ $c->next_visit ? \Carbon\Carbon::parse($c->next_visit)->format('M j, g:i A') : '—' }}</td>
                        <td>@if ($c->no_shows)<x-badge color="rose">{{ $c->no_shows }}</x-badge>@else<span class="text-zinc-300">0</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $customers->links() }}</div>
</x-admin-layout>
