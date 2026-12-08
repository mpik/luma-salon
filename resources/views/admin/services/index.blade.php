<x-admin-layout title="Services">
    <x-page-header title="Services" subtitle="Your service menu. Prices and durations are used for online booking and invoices.">
        <x-slot:actions>
            <a href="{{ route('admin.services.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> New service</a>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-6">
        @foreach ($categories as $category)
            <div class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-3">
                    <h2 class="font-semibold">{{ $category->name }}</h2>
                    <span class="text-xs text-zinc-500">{{ $category->services->count() }} services</span>
                </div>
                <table class="table-base">
                    <thead><tr><th>Service</th><th>Duration</th><th>Price</th><th>Staff</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-zinc-100">
                        @forelse ($category->services as $service)
                            <tr class="hover:bg-zinc-50/60">
                                <td>
                                    <div class="font-medium text-zinc-900">{{ $service->name }}</div>
                                    <div class="max-w-md truncate text-xs text-zinc-500">{{ $service->description }}</div>
                                </td>
                                <td class="whitespace-nowrap">{{ $service->durationLabel() }}@if($service->buffer_min)<span class="text-xs text-zinc-400"> +{{ $service->buffer_min }}m</span>@endif</td>
                                <td class="font-medium tabular-nums">{{ money($service->price) }}</td>
                                <td>{{ $service->staff_count }}</td>
                                <td>@if ($service->is_active)<x-badge color="emerald">Active</x-badge>@else<x-badge>Inactive</x-badge>@endif</td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('admin.services.edit', $service) }}" class="btn-secondary btn-sm">Edit</a>
                                    <form method="POST" action="{{ route('admin.services.destroy', $service) }}" class="inline" onsubmit="return confirm('Delete this service?')">
                                        @csrf @method('DELETE')
                                        <button class="btn-sm btn text-zinc-500 hover:text-rose-600"><x-icon name="trash" class="size-4" /></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="py-6 text-center text-zinc-400">No services in this category yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endforeach

        <form method="POST" action="{{ route('admin.service-categories.store') }}" class="card flex flex-col gap-3 p-5 sm:flex-row sm:items-end">
            @csrf
            <div class="flex-1">
                <label class="label" for="cat">Add a category</label>
                <input id="cat" name="name" class="input" placeholder="e.g. Bridal">
                <x-field-error name="name" />
            </div>
            <button class="btn-secondary">Add category</button>
        </form>
    </div>
</x-admin-layout>
