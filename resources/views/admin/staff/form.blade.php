<x-admin-layout :title="$member->exists ? $member->name : 'Add staff'">
    <x-page-header :title="$member->exists ? $member->name : 'Add staff member'" :subtitle="$member->title" />
    <x-errors />

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <form method="POST" action="{{ $member->exists ? route('admin.staff.update', $member) : route('admin.staff.store') }}" class="space-y-6 xl:col-span-2">
            @csrf
            @if ($member->exists) @method('PUT') @endif

            <div class="card p-6">
                <h2 class="mb-4 font-semibold">Profile</h2>
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div><label class="label">Full name</label><input name="name" value="{{ old('name', $member->name) }}" class="input" required></div>
                    <div><label class="label">Title</label><input name="title" value="{{ old('title', $member->title) }}" class="input" placeholder="Senior Stylist"></div>
                    <div class="sm:col-span-2"><label class="label">Short bio (website)</label><textarea name="bio" rows="2" class="input">{{ old('bio', $member->bio) }}</textarea></div>
                    <div><label class="label">Calendar color</label><input type="color" name="calendar_color" value="{{ old('calendar_color', $member->calendar_color) }}" class="h-10 w-20 cursor-pointer rounded-lg border border-zinc-300"></div>
                    <div><label class="label">Commission (%)</label><input type="number" step="0.5" min="0" max="100" name="commission_rate" value="{{ old('commission_rate', $member->commission_rate) }}" class="input"></div>
                </div>
                <div class="mt-5 flex flex-wrap gap-6 text-sm">
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $member->is_active)) class="rounded border-zinc-300 text-brand-600"> Active</label>
                    <label class="flex items-center gap-2"><input type="checkbox" name="is_bookable" value="1" @checked(old('is_bookable', $member->is_bookable)) class="rounded border-zinc-300 text-brand-600"> Bookable online</label>
                </div>
            </div>

            <div class="card p-6">
                <h2 class="font-semibold">Weekly working hours</h2>
                <p class="mb-4 text-sm text-zinc-500">Online booking only offers times inside these hours and inside the salon's opening hours.</p>
                <div class="divide-y divide-zinc-100">
                    @foreach (\App\Models\BusinessHour::DAYS as $d => $day)
                        @php
                            $row = $member->exists ? $member->schedules->firstWhere('weekday', $d) : null;
                            $salon = $hours[$d] ?? null;
                            $default = old("schedule.$d", ['enabled' => (bool) $row, 'start' => $row ? substr($row->start_time, 0, 5) : substr($salon?->open_time ?? '09:00', 0, 5), 'end' => $row ? substr($row->end_time, 0, 5) : substr($salon?->close_time ?? '17:00', 0, 5)]);
                        @endphp
                        <div class="flex flex-wrap items-center gap-4 py-3" x-data="{ on: {{ ! empty($default['enabled']) ? 'true' : 'false' }} }">
                            <label class="flex w-36 items-center gap-2 text-sm font-medium">
                                <input type="checkbox" name="schedule[{{ $d }}][enabled]" value="1" x-model="on" class="rounded border-zinc-300 text-brand-600"> {{ $day }}
                            </label>
                            <div class="flex items-center gap-2" x-show="on">
                                <input type="time" name="schedule[{{ $d }}][start]" value="{{ $default['start'] }}" class="input w-32">
                                <span class="text-zinc-500">to</span>
                                <input type="time" name="schedule[{{ $d }}][end]" value="{{ $default['end'] }}" class="input w-32">
                            </div>
                            <span x-show="!on" class="text-sm text-zinc-500">Day off</span>
                            @if ($salon?->is_closed)<span class="text-xs text-amber-600">Salon closed</span>@endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card p-6">
                <h2 class="font-semibold">Services offered</h2>
                @php $selected = old('service_ids', $member->exists ? $member->services->pluck('id')->all() : []); @endphp
                <div class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    @foreach ($categories as $cat)
                        <div>
                            <div class="mb-2 text-xs font-semibold tracking-wide text-zinc-500 uppercase">{{ $cat->name }}</div>
                            <div class="space-y-1.5">
                                @foreach ($cat->services as $svc)
                                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="service_ids[]" value="{{ $svc->id }}" @checked(in_array($svc->id, $selected)) class="rounded border-zinc-300 text-brand-600"> {{ $svc->name }}</label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex gap-2">
                <button class="btn-primary">Save</button>
                <a href="{{ route('admin.staff.index') }}" class="btn-secondary">Back</a>
            </div>
        </form>

        @if ($member->exists)
            <div class="space-y-6">
                <div class="card p-6">
                    <h2 class="font-semibold">Time off</h2>
                    <p class="mb-4 text-sm text-zinc-500">Vacation, sick days or a long break. These hours are blocked for booking.</p>
                    <div class="space-y-2">
                        @forelse ($member->timeOff as $off)
                            <div class="flex items-start justify-between gap-2 rounded-lg bg-zinc-50 px-3 py-2 text-sm">
                                <div>
                                    <div class="font-medium">{{ $off->start_at->format('M j, g:i A') }} – {{ $off->end_at->isSameDay($off->start_at) ? $off->end_at->format('g:i A') : $off->end_at->format('M j, g:i A') }}</div>
                                    <div class="text-xs text-zinc-500">{{ $off->reason ?: 'No reason given' }}</div>
                                </div>
                                <form method="POST" action="{{ route('admin.staff.time-off.destroy', [$member, $off]) }}">@csrf @method('DELETE')<button class="text-zinc-500 hover:text-rose-600"><x-icon name="x" class="size-4" /></button></form>
                            </div>
                        @empty
                            <p class="text-sm text-zinc-500">No upcoming time off.</p>
                        @endforelse
                    </div>
                    <form method="POST" action="{{ route('admin.staff.time-off.store', $member) }}" class="mt-5 space-y-3 border-t border-zinc-100 pt-5">
                        @csrf
                        <div><label class="label">From</label><input type="datetime-local" name="start_at" class="input" required></div>
                        <div><label class="label">Until</label><input type="datetime-local" name="end_at" class="input" required></div>
                        <div><label class="label">Reason</label><input name="reason" class="input" placeholder="Vacation"></div>
                        <button class="btn-secondary w-full">Add time off</button>
                    </form>
                </div>
                <div class="card p-6 text-sm">
                    <h2 class="mb-2 font-semibold">Login account</h2>
                    @if ($member->user)
                        <p class="text-zinc-600">{{ $member->user->email }}</p>
                        <p class="mt-1 text-zinc-500">Can sign in to see their own schedule.</p>
                    @else
                        <p class="text-zinc-500">No login yet.</p>
                        <a href="{{ route('admin.users.create') }}" class="mt-3 inline-flex text-brand-600 hover:underline">Create stylist account →</a>
                    @endif
                </div>
            </div>
        @endif
    </div>
</x-admin-layout>
