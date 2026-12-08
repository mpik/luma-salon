<x-admin-layout title="User accounts">
    <x-page-header title="User accounts" subtitle="Who can sign in to the admin panel and what they can see.">
        <x-slot:actions><a href="{{ route('admin.users.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> New account</a></x-slot:actions>
    </x-page-header>

    <div class="card overflow-x-auto">
        <table class="table-base">
            <thead><tr><th>Name</th><th>Role</th><th>Linked staff</th><th>Last login</th><th>Status</th><th></th></tr></thead>
            <tbody class="divide-y divide-zinc-100">
                @foreach ($users as $u)
                    <tr>
                        <td><div class="font-medium text-zinc-900">{{ $u->name }}</div><div class="text-xs text-zinc-500">{{ $u->email }}</div></td>
                        <td><x-badge :color="['owner' => 'violet', 'receptionist' => 'sky', 'stylist' => 'brand'][$u->role]" class="capitalize">{{ $u->role }}</x-badge></td>
                        <td>{{ $u->staff?->name ?? '—' }}</td>
                        <td class="text-zinc-500">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                        <td>@if ($u->is_active)<x-badge color="emerald">Active</x-badge>@else<x-badge>Disabled</x-badge>@endif</td>
                        <td class="text-right"><a href="{{ route('admin.users.edit', $u) }}" class="btn-secondary btn-sm">Edit</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-6 grid gap-4 text-sm sm:grid-cols-3">
        <div class="card p-4"><div class="font-semibold">Owner</div><p class="mt-1 text-zinc-500">Full access: setup, reports, accounts.</p></div>
        <div class="card p-4"><div class="font-semibold">Receptionist</div><p class="mt-1 text-zinc-500">Calendar, bookings, customers and checkout.</p></div>
        <div class="card p-4"><div class="font-semibold">Stylist</div><p class="mt-1 text-zinc-500">Their own schedule and appointments only.</p></div>
    </div>
</x-admin-layout>
