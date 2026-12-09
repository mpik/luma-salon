@php $s = fn ($k) => \App\Models\Setting::get($k); $fmt = fn ($t) => $t ? date('g:i A', strtotime($t)) : null; @endphp
<x-site-layout>
    {{-- Hero --}}
    <section class="mx-auto max-w-6xl px-5 pt-2">
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_420px]">
            <div class="panel flex min-w-0 flex-col justify-between p-6 sm:p-8 md:p-12">
                <div>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($categories as $cat)
                            <a href="#services" class="chip">{{ $cat->name }}</a>
                        @endforeach
                    </div>
                    <h1 class="mt-10 max-w-xl text-5xl leading-[1.02] font-normal tracking-[-0.03em] text-zinc-900 md:text-[68px]">Book the chair,<br><span class="text-zinc-500">not the phone call.</span></h1>
                    <p class="mt-6 max-w-md text-lg text-zinc-500">{{ $s('tagline') }}. Choose a service, a stylist and a real open time. Confirmed in under a minute.</p>
                    <div class="mt-8 flex flex-wrap gap-3">
                        <a href="{{ route('book') }}" class="btn-primary px-7 py-3.5 text-[15px]">Book an appointment</a>
                        <a href="#services" class="btn-secondary px-7 py-3.5 text-[15px]">See prices</a>
                    </div>
                </div>
                <div class="mt-12 grid grid-cols-3 gap-2 sm:max-w-md">
                    <div class="tile"><div class="text-xs text-zinc-500">Rating</div><div class="mt-1 text-2xl leading-none font-medium tabular-nums">{{ number_format($stats['rating'], 1) }}</div></div>
                    <div class="tile"><div class="text-xs text-zinc-500">Clients</div><div class="mt-1 text-2xl leading-none font-medium tabular-nums">{{ number_format(floor($stats['clients'] / 50) * 50) }}+</div></div>
                    <div class="tile"><div class="text-xs text-zinc-500">Stylists</div><div class="mt-1 text-2xl leading-none font-medium tabular-nums">{{ $team->count() }}</div></div>
                </div>
            </div>

            {{-- Product preview: open slots --}}
            <div class="panel flex flex-col p-6">
                <div class="flex items-center justify-between">
                    <div class="eyebrow">Open slots</div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-xs text-emerald-700"><span class="size-1.5 rounded-full bg-emerald-500"></span>Live</span>
                </div>
                <div class="mt-3 text-2xl font-normal tracking-tight">This week at {{ Str::before($s('salon_name'), ' ') }}</div>
                <div class="mt-4 flex gap-1 rounded-full bg-zinc-100 p-1 text-sm">
                    @foreach (['Today', 'Tomorrow', 'Weekend'] as $i => $d)
                        <span @class(['flex-1 rounded-full py-1.5 text-center', 'bg-white text-zinc-900 shadow-sm' => $i === 0, 'text-zinc-500' => $i !== 0])>{{ $d }}</span>
                    @endforeach
                </div>
                <ul class="mt-4 space-y-2">
                    @foreach ($team->take(4) as $i => $m)
                        @php $slots = [['10:15', '1:30', '4:45'], ['11:00', '2:15'], ['9:30', '12:45', '3:00'], ['5:15']][$i] ?? ['3:30']; @endphp
                        <li class="flex items-center gap-3 rounded-2xl px-3 py-2.5 ring-1 ring-zinc-200/70">
                            <span class="grid size-9 shrink-0 place-items-center rounded-full text-xs font-medium text-white" style="background: {{ $m->calendar_color }}">{{ $m->initials() }}</span>
                            <div class="min-w-0 flex-1"><div class="truncate text-sm font-medium">{{ $m->name }}</div><div class="truncate text-xs text-zinc-500">{{ $m->title }}</div></div>
                            <div class="flex gap-1">
                                @foreach ($slots as $t)<span class="rounded-full bg-brand-50 px-2 py-0.5 text-xs text-brand-700 tabular-nums">{{ $t }}</span>@endforeach
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-4 rounded-2xl bg-zinc-50 p-4 ring-1 ring-zinc-100">
                    <div class="flex items-center justify-between text-sm"><span class="text-zinc-500">Women's Haircut & Style</span><span class="tabular-nums">1h</span></div>
                    <div class="mt-1.5 flex items-center justify-between text-sm"><span class="text-zinc-500">Reminder</span><span>Day before, by email</span></div>
                </div>
                <a href="{{ route('book') }}" class="btn-primary mt-auto w-full py-3.5 text-[15px] max-lg:mt-4 lg:mt-5">Pick a time</a>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="mx-auto mt-4 max-w-6xl px-5">
        <div class="grid gap-4 md:grid-cols-3">
            @foreach ([['scissors', 'Choose your services', 'Combine a cut with a blowout or add a manicure. Time adds up automatically.'], ['calendar', 'Pick a real free slot', 'Live availability for every stylist. No back-and-forth messages.'], ['mail', 'Get reminded', 'Instant confirmation, a reminder the day before, one-click reschedule.']] as $i => [$icon, $t, $d])
                <div class="panel flex gap-4 p-6">
                    <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-brand-50 text-brand-600"><x-icon :name="$icon" /></span>
                    <div><div class="text-xs text-zinc-500 tabular-nums">Step {{ $i + 1 }}</div><div class="font-medium">{{ $t }}</div><p class="mt-1 text-sm text-zinc-500">{{ $d }}</p></div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Services --}}
    <section id="services" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-20">
        <div class="max-w-xl">
            <div class="eyebrow">Menu & prices</div>
            <h2 class="mt-2 text-4xl font-normal tracking-[-0.02em]">Services</h2>
            <p class="mt-3 text-zinc-600">Transparent prices, no surprises. Every service includes a consultation with your stylist.</p>
        </div>
        <div x-data="{ tab: {{ $categories->first()?->id ?? 0 }} }" class="mt-8">
            <div class="flex flex-wrap gap-2">
                @foreach ($categories as $cat)
                    <button @click="tab = {{ $cat->id }}" class="cursor-pointer rounded-full px-5 py-2 text-sm transition-colors" :class="tab === {{ $cat->id }} ? 'bg-brand-600 text-white shadow-sm' : 'bg-white text-zinc-600 ring-1 ring-zinc-200 hover:bg-zinc-50'">{{ $cat->name }}</button>
                @endforeach
            </div>
            @foreach ($categories as $cat)
                <div x-show="tab === {{ $cat->id }}" @if (! $loop->first) x-cloak @endif class="panel mt-4 grid gap-2 p-3 md:grid-cols-2">
                    @foreach ($cat->services as $svc)
                        <div class="group flex items-start justify-between gap-6 rounded-2xl p-5 ring-1 ring-zinc-200/70 transition-colors hover:bg-zinc-50">
                            <div>
                                <div class="font-medium">{{ $svc->name }}</div>
                                <p class="mt-1 text-sm text-zinc-500">{{ $svc->description }}</p>
                                <div class="mt-3 inline-flex items-center gap-1 text-xs text-zinc-500"><x-icon name="clock" class="size-3.5" /> {{ $svc->durationLabel() }}</div>
                            </div>
                            <div class="text-right">
                                <div class="text-2xl font-normal tabular-nums">{{ money($svc->price, 0) }}</div>
                                <a href="{{ route('book', ['service' => [$svc->id]]) }}" class="mt-3 inline-flex rounded-full bg-brand-50 px-3 py-1 text-xs text-brand-700 transition-colors group-hover:bg-brand-600 group-hover:text-white">Book</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

    {{-- Team --}}
    <section id="team" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-20">
        <div class="max-w-xl">
            <div class="eyebrow">The team</div>
            <h2 class="mt-2 text-4xl font-normal tracking-[-0.02em]">Meet your stylists</h2>
        </div>
        <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($team as $m)
                <div class="panel p-5 text-center">
                    @if ($m->photo_path && file_exists(public_path($m->photo_path)))
                        <img src="{{ asset($m->photo_path) }}" alt="{{ $m->name }}" class="mx-auto size-24 rounded-full object-cover">
                    @else
                        <div class="mx-auto grid size-24 place-items-center rounded-full text-3xl font-normal text-white" style="background: {{ $m->calendar_color }}">{{ $m->initials() }}</div>
                    @endif
                    <div class="mt-4 font-medium">{{ $m->name }}</div>
                    <div class="text-sm text-zinc-500">{{ $m->title }}</div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Reviews --}}
    @if ($testimonials->isNotEmpty())
        <section id="reviews" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-20">
            <div class="max-w-xl">
                <div class="eyebrow">Reviews</div>
                <h2 class="mt-2 text-4xl font-normal tracking-[-0.02em]">Loved by our clients</h2>
            </div>
            <div class="mt-8 grid gap-4 md:grid-cols-3">
                @foreach ($testimonials as $t)
                    <figure class="panel p-6">
                        <div class="text-amber-500">{{ str_repeat('★', $t->rating) }}<span class="text-zinc-200">{{ str_repeat('★', 5 - $t->rating) }}</span></div>
                        <blockquote class="mt-4 text-zinc-700">“{{ $t->content }}”</blockquote>
                        <figcaption class="mt-4 text-sm font-medium text-zinc-500">{{ $t->display_name }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Gallery (only when images are uploaded) --}}
    @if ($gallery->isNotEmpty())
        <section class="mx-auto max-w-6xl px-5 pt-20">
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach ($gallery as $img)
                    <img src="{{ asset($img->image_path) }}" alt="{{ $img->caption }}" class="aspect-square w-full rounded-2xl object-cover">
                @endforeach
            </div>
        </section>
    @endif

    {{-- Visit --}}
    <section id="visit" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-20">
        <div class="grid gap-4 md:grid-cols-2">
            <div class="panel flex flex-col p-8 md:p-10">
                <div class="eyebrow">Visit</div>
                <h2 class="mt-2 text-4xl font-normal tracking-[-0.02em]">Come say hi</h2>
                <div class="mt-8 space-y-2">
                    <div class="flex items-center gap-3 rounded-2xl px-4 py-3 ring-1 ring-zinc-200/70"><x-icon name="map-pin" class="size-5 shrink-0 text-brand-600" /> {{ $s('address') }}</div>
                    <div class="flex items-center gap-3 rounded-2xl px-4 py-3 ring-1 ring-zinc-200/70"><x-icon name="phone" class="size-5 shrink-0 text-brand-600" /> {{ $s('phone') }}</div>
                    <div class="flex items-center gap-3 rounded-2xl px-4 py-3 ring-1 ring-zinc-200/70"><x-icon name="mail" class="size-5 shrink-0 text-brand-600" /> {{ $s('email') }}</div>
                </div>
                <a href="{{ route('book') }}" class="btn-primary mt-8 w-full py-3.5 text-[15px] md:mt-auto">Book your visit</a>
            </div>
            <div class="panel p-8 md:p-10">
                <div class="eyebrow mb-4">Opening hours</div>
                <dl class="space-y-1 text-sm">
                    @foreach ([1, 2, 3, 4, 5, 6, 0] as $d)
                        @php $h = $hours->firstWhere('weekday', $d); $isToday = now()->dayOfWeek === $d; @endphp
                        <div @class(['flex items-center justify-between rounded-xl px-4 py-2.5', 'bg-brand-50 text-brand-800' => $isToday, 'text-zinc-600' => ! $isToday])>
                            <dt>{{ \App\Models\BusinessHour::DAYS[$d] }} @if ($isToday)<span class="ml-1 text-xs text-brand-600">· today</span>@endif</dt>
                            <dd class="tabular-nums">{{ $h && ! $h->is_closed ? $fmt($h->open_time).' – '.$fmt($h->close_time) : 'Closed' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>
</x-site-layout>
