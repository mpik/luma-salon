{{--
    Shared booking wizard.
    Expects: $servicesJson, $categories, $action (form URL), $isAdmin (bool)
--}}
<div x-data="bookingWizard({{ Js::from([
        'services' => $servicesJson,
        'preselected' => $preselected ?? [],
        'currency' => \App\Models\Setting::get('currency_symbol'),
        'isAdmin' => $isAdmin,
        'endpoints' => ['staff' => route('availability.staff'), 'dates' => route('availability.dates'), 'slots' => route('availability.slots')],
    ]) }})" class="grid gap-6 lg:grid-cols-3">

    <div class="lg:col-span-2">
        {{-- Progress --}}
        <ol class="mb-6 grid grid-cols-4 gap-2 text-xs font-medium">
            @foreach (['Services', 'Stylist', 'Date & time', 'Your details'] as $i => $label)
                <li class="flex flex-col gap-2">
                    <span class="h-1 rounded-full" :class="step >= {{ $i + 1 }} ? 'bg-brand-600' : 'bg-zinc-200'"></span>
                    <span :class="step >= {{ $i + 1 }} ? 'text-brand-700' : 'text-zinc-500'">{{ $i + 1 }}. {{ $label }}</span>
                </li>
            @endforeach
        </ol>

        {{-- Step 1: services --}}
        <section x-show="step === 1" class="space-y-6">
            @foreach ($categories as $category)
                <div>
                    <h3 class="mb-3 text-sm font-semibold tracking-wide text-zinc-500 uppercase">{{ $category->name }}</h3>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($category->services as $svc)
                            <button type="button" @click="toggle({{ $svc->id }})"
                                class="flex items-start justify-between gap-3 rounded-xl border bg-white p-4 text-left transition"
                                :class="selected.includes({{ $svc->id }}) ? 'border-brand-500 ring-2 ring-brand-500/20' : 'border-zinc-200 hover:border-zinc-300'">
                                <div>
                                    <div class="font-medium text-zinc-900">{{ $svc->name }}</div>
                                    <div class="mt-0.5 text-xs text-zinc-500">{{ $svc->durationLabel() }}</div>
                                    @if (! $isAdmin && $svc->description)<div class="mt-2 text-sm text-zinc-500">{{ $svc->description }}</div>@endif
                                </div>
                                <div class="flex flex-col items-end gap-2">
                                    <span class="font-semibold">{{ money($svc->price, 0) }}</span>
                                    <span class="grid size-5 place-items-center rounded-full border" :class="selected.includes({{ $svc->id }}) ? 'border-brand-600 bg-brand-600 text-white' : 'border-zinc-300'">
                                        <x-icon name="check" class="size-3" x-show="selected.includes({{ $svc->id }})" />
                                    </span>
                                </div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </section>

        {{-- Step 2: stylist --}}
        <section x-show="step === 2" x-cloak>
            <h2 class="mb-4 text-lg font-semibold">Choose your stylist</h2>
            <div class="grid gap-3 sm:grid-cols-2">
                <button type="button" @click="chooseStaff(null)" class="flex items-center gap-4 rounded-2xl border border-zinc-200/80 bg-white p-4 text-left hover:border-brand-400">
                    <span class="grid size-12 place-items-center rounded-full bg-brand-50 text-brand-600"><x-icon name="user-group" /></span>
                    <div><div class="font-medium">Any available stylist</div><div class="text-sm text-zinc-500">Most available times</div></div>
                </button>
                <template x-for="s in staffList" :key="s.id">
                    <button type="button" @click="chooseStaff(s.id)" class="flex items-center gap-4 rounded-2xl border border-zinc-200/80 bg-white p-4 text-left hover:border-brand-400">
                        <template x-if="s.photo"><img :src="s.photo" class="size-12 rounded-full object-cover" alt=""></template>
                        <template x-if="!s.photo"><span class="grid size-12 place-items-center rounded-full font-semibold text-white" :style="`background:${s.color}`" x-text="s.initials"></span></template>
                        <div><div class="font-medium" x-text="s.name"></div><div class="text-sm text-zinc-500" x-text="s.title"></div></div>
                    </button>
                </template>
            </div>
            <p x-show="!staffList.length" class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-800">No single stylist offers all of these services together. Try booking them separately.</p>
        </section>

        {{-- Step 3: date & time --}}
        <section x-show="step === 3" x-cloak class="grid gap-6 md:grid-cols-2">
            <div class="rounded-2xl border border-zinc-200/80 bg-white p-4">
                <div class="mb-3 flex items-center justify-between">
                    <button type="button" @click="shiftMonth(-1)" :disabled="!canGoBack" class="rounded-lg p-1.5 hover:bg-zinc-100 disabled:opacity-30"><x-icon name="chevron-left" class="size-4" /></button>
                    <div class="font-semibold" x-text="monthLabel"></div>
                    <button type="button" @click="shiftMonth(1)" class="rounded-lg p-1.5 hover:bg-zinc-100"><x-icon name="chevron-right" class="size-4" /></button>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-xs text-zinc-500">
                    @foreach (['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as $d)<div class="py-1">{{ $d }}</div>@endforeach
                </div>
                <div class="grid grid-cols-7 gap-1 text-sm" :class="loading && 'opacity-50'">
                    <template x-for="(cell, i) in calendarCells" :key="i">
                        <div>
                            <button type="button" x-show="cell" @click="pickDate(cell)" :disabled="!dates[cell]"
                                class="aspect-square w-full cursor-pointer rounded-full transition-colors"
                                :class="date === cell ? 'bg-brand-600 text-white' : (dates[cell] ? 'text-zinc-900 hover:bg-brand-50' : 'text-zinc-300 line-through decoration-zinc-200')"
                                x-text="cell ? parseInt(cell.slice(8)) : ''"></button>
                        </div>
                    </template>
                </div>
            </div>
            <div>
                <div x-show="!date" class="grid h-full place-items-center rounded-2xl border border-dashed border-zinc-300 p-6 text-center text-sm text-zinc-500">Pick a date to see available times</div>
                <div x-show="date" class="space-y-4">
                    <div class="font-medium" x-text="dateLabel"></div>
                    <template x-for="[label, list] in slotGroups()" :key="label">
                        <div>
                            <div class="eyebrow mb-2" x-text="label"></div>
                            <div class="grid grid-cols-3 gap-2">
                                <template x-for="s in list" :key="s.time">
                                    <button type="button" @click="time = s.time; step = 4" class="cursor-pointer rounded-full border py-2 text-sm tabular-nums transition-colors"
                                        :class="time === s.time ? 'border-brand-600 bg-brand-600 text-white' : 'border-zinc-200 bg-white hover:border-brand-400'" x-text="s.label"></button>
                                </template>
                            </div>
                        </div>
                    </template>
                    <p x-show="date && !slots.length && !loading" class="text-sm text-zinc-500">No free times left on this day.</p>
                </div>
            </div>
        </section>

        {{-- Step 4: details --}}
        <section x-show="step === 4" x-cloak>
            <form method="POST" action="{{ $action }}" class="space-y-5 rounded-2xl border border-zinc-200/80 bg-white p-6">
                @csrf
                <template x-for="id in selected" :key="id"><input type="hidden" name="services[]" :value="id"></template>
                <input type="hidden" name="staff_id" :value="staffId ?? ''">
                <input type="hidden" name="date" :value="date">
                <input type="hidden" name="time" :value="time">
                <input type="text" name="website" class="hidden" tabindex="-1" autocomplete="off">

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2"><label class="label">Full name</label><input name="name" value="{{ old('name') }}" class="input" required autocomplete="name"></div>
                    <div><label class="label">Phone</label><input name="phone" value="{{ old('phone') }}" class="input" required autocomplete="tel" placeholder="(555) 123-4567"></div>
                    <div><label class="label">Email {{ $isAdmin ? '(optional)' : '' }}</label><input name="email" type="email" value="{{ old('email') }}" class="input" {{ $isAdmin ? '' : 'required' }} autocomplete="email"></div>
                    @if ($isAdmin)
                        <div>
                            <label class="label">Booked via</label>
                            <select name="source" class="input"><option value="phone">Phone call</option><option value="walk_in">Walk-in</option><option value="online">Online</option></select>
                        </div>
                    @endif
                    <div class="sm:col-span-2"><label class="label">Notes (optional)</label><textarea name="note" rows="2" class="input" placeholder="Allergies, hair length, special requests…">{{ old('note') }}</textarea></div>
                </div>
                @unless ($isAdmin)
                    <p class="text-xs text-zinc-500">Free cancellation up to {{ \App\Models\Setting::get('cancel_limit_hours') }} hours before your appointment. You'll get a confirmation email with a link to manage your booking.</p>
                @endunless
                <button class="btn-primary w-full py-3 text-base">{{ $isAdmin ? 'Create booking' : 'Confirm booking' }}</button>
            </form>
        </section>
    </div>

    {{-- Summary --}}
    <aside class="lg:sticky lg:top-24 lg:self-start">
        <div class="rounded-2xl border border-zinc-200/80 bg-white p-5">
            <h3 class="font-semibold">Your appointment</h3>
            <div x-show="!selected.length" class="mt-3 text-sm text-zinc-500">No services selected yet.</div>
            <ul class="mt-3 space-y-2 text-sm">
                <template x-for="s in selectedServices" :key="s.id">
                    <li class="flex justify-between gap-3"><span x-text="s.name"></span><span class="font-medium tabular-nums" x-text="money(s.price)"></span></li>
                </template>
            </ul>
            <div x-show="selected.length" class="mt-4 space-y-2 border-t border-zinc-100 pt-4 text-sm text-zinc-600">
                <div class="flex items-center gap-2"><x-icon name="clock" class="size-4 text-zinc-500" /><span x-text="minutes(duration)"></span></div>
                <div x-show="step > 2" class="flex items-center gap-2"><x-icon name="users" class="size-4 text-zinc-500" /><span x-text="staffName"></span></div>
                <div x-show="date" class="flex items-center gap-2"><x-icon name="calendar" class="size-4 text-zinc-500" /><span x-text="dateLabel + (time ? ', ' + timeLabel : '')"></span></div>
            </div>
            <div x-show="selected.length" class="mt-4 flex justify-between border-t border-zinc-100 pt-4 font-semibold"><span>Total</span><span class="tabular-nums" x-text="money(total)"></span></div>
            <div class="mt-5 flex gap-2">
                <button type="button" x-show="step > 1" @click="step--" class="btn-secondary flex-1">Back</button>
                <button type="button" x-show="step === 1" @click="goToStaff()" :disabled="!selected.length || loading" class="btn-primary flex-1">Continue</button>
            </div>
        </div>
    </aside>
</div>
