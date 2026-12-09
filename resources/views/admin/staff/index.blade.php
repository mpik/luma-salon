<x-admin-layout title="Staff">
    <x-page-header title="Staff & schedules" subtitle="Team members, their working hours and the services they offer.">
        <x-slot:actions>
            <a href="{{ route('admin.staff.create') }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Add staff</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid grid-cols-1 gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($staff as $member)
            <a href="{{ route('admin.staff.edit', $member) }}" class="card group block p-5 transition hover:border-brand-300 hover:shadow-md">
                <div class="flex items-center gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-full text-base font-semibold text-white" style="background: {{ $member->calendar_color }}">{{ $member->initials() }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="truncate font-semibold group-hover:text-brand-700">{{ $member->name }}</div>
                        <div class="truncate text-sm text-zinc-500">{{ $member->title }}</div>
                    </div>
                    @unless ($member->is_active)<x-badge>Inactive</x-badge>@endunless
                </div>
                <div class="mt-4 flex gap-1">
                    @foreach (['S', 'M', 'T', 'W', 'T', 'F', 'S'] as $d => $letter)
                        @php $works = $member->schedules->where('weekday', $d)->isNotEmpty(); @endphp
                        <span @class(['grid size-7 place-items-center rounded-md text-xs font-medium', 'bg-brand-50 text-brand-700' => $works, 'bg-zinc-100 text-zinc-500' => ! $works])>{{ $letter }}</span>
                    @endforeach
                </div>
                <div class="mt-4 grid grid-cols-3 gap-2 border-t border-zinc-100 pt-4 text-center text-xs text-zinc-500">
                    <div><div class="text-base font-semibold text-zinc-900">{{ $member->services_count }}</div>services</div>
                    <div><div class="text-base font-semibold text-zinc-900">{{ $member->upcoming_bookings_count }}</div>upcoming</div>
                    <div><div class="text-base font-semibold text-zinc-900">{{ (float) $member->commission_rate }}%</div>commission</div>
                </div>
            </a>
        @endforeach
    </div>
</x-admin-layout>
