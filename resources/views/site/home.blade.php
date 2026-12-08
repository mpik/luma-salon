@php $s = fn ($k) => \App\Models\Setting::get($k); $fmt = fn ($t) => $t ? date('g:i A', strtotime($t)) : null; @endphp
<x-site-layout>
    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <div class="pointer-events-none absolute -top-40 -right-40 size-[38rem] rounded-full bg-brand-200/50 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-52 -left-32 size-[30rem] rounded-full bg-amber-100/70 blur-3xl"></div>
        <div class="relative mx-auto grid max-w-6xl items-center gap-14 px-5 pt-16 pb-20 md:grid-cols-2 md:pt-24">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-brand-200 bg-white px-3 py-1 text-xs font-medium text-brand-700">
                    <span class="size-1.5 rounded-full bg-emerald-500"></span> Booking open for this week
                </span>
                <h1 class="mt-6 font-display text-5xl leading-[1.05] font-semibold tracking-tight text-zinc-900 md:text-6xl">Look good.<br>Feel <em class="text-brand-600">better.</em></h1>
                <p class="mt-6 max-w-md text-lg text-zinc-600">{{ $s('tagline') }}. Pick your service, your stylist and a time that suits you. It takes less than a minute.</p>
                <div class="mt-8 flex flex-wrap gap-3">
                    <a href="{{ route('book') }}" class="btn-primary rounded-full px-7 py-3 text-base">Book an appointment</a>
                    <a href="#services" class="btn-secondary rounded-full px-7 py-3 text-base">See prices</a>
                </div>
                <div class="mt-10 flex items-center gap-8 text-sm text-zinc-500">
                    <div><div class="text-2xl font-semibold text-zinc-900">{{ number_format($stats['rating'], 1) }}<span class="text-amber-500">★</span></div>average rating</div>
                    <div class="h-10 w-px bg-zinc-200"></div>
                    <div><div class="text-2xl font-semibold text-zinc-900">{{ number_format(floor($stats['clients'] / 50) * 50) }}+</div>happy clients</div>
                    <div class="h-10 w-px bg-zinc-200"></div>
                    <div><div class="text-2xl font-semibold text-zinc-900">{{ $team->count() }}</div>expert stylists</div>
                </div>
            </div>

            {{-- Visual: product-style cards instead of stock photos --}}
            <div class="relative mx-auto w-full max-w-md">
                <div class="aspect-[4/5] overflow-hidden rounded-[2.5rem] bg-gradient-to-br from-brand-500 via-brand-600 to-brand-800 p-8 text-white shadow-2xl shadow-brand-900/20">
                    <svg class="absolute inset-0 size-full opacity-20" viewBox="0 0 400 500" fill="none"><circle cx="320" cy="90" r="140" stroke="white" stroke-width="1"/><circle cx="320" cy="90" r="100" stroke="white" stroke-width="1"/><circle cx="60" cy="440" r="160" stroke="white" stroke-width="1"/></svg>
                    <div class="relative font-display text-3xl leading-tight font-semibold">Your hour<br>of calm.</div>
                    <div class="relative mt-3 text-sm text-white/80">Hair · Nails · Skin · Massage</div>
                    <div class="relative mt-8 flex flex-wrap gap-2">
                        @foreach ($categories->flatMap->services->take(5) as $svc)
                            <span class="rounded-full bg-white/15 px-3 py-1 text-xs backdrop-blur">{{ $svc->name }}</span>
                        @endforeach
                    </div>
                    <div class="relative mt-10 space-y-2.5">
                        @foreach ([['9:30 AM', "Women's Haircut", 0], ['11:00 AM', 'Gel Manicure', 2], ['1:15 PM', 'Signature Facial', 3]] as [$t, $svc, $idx])
                            @php $m = $team[$idx] ?? $team->first(); @endphp
                            <div class="flex items-center gap-3 rounded-xl bg-white/10 px-3 py-2.5 backdrop-blur">
                                <span class="grid size-8 place-items-center rounded-full bg-white text-[10px] font-semibold" style="color: {{ $m?->calendar_color }}">{{ $m?->initials() }}</span>
                                <div class="flex-1 text-sm"><div class="font-medium">{{ $svc }}</div><div class="text-xs text-white/70">with {{ $m?->name }}</div></div>
                                <span class="text-xs font-medium text-white/90">{{ $t }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="absolute -bottom-6 -left-6 w-64 rounded-2xl bg-white p-4 shadow-xl md:-left-12">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 place-items-center rounded-full bg-emerald-50 text-emerald-600"><x-icon name="check" /></span>
                        <div><div class="text-sm font-semibold">Appointment confirmed</div><div class="text-xs text-zinc-500">Tomorrow · 10:30 AM · Balayage</div></div>
                    </div>
                </div>
                <div class="absolute top-10 -right-4 w-52 rounded-2xl bg-white p-4 shadow-xl md:-right-10">
                    <div class="text-xs text-zinc-500">Next free slot</div>
                    <div class="mt-1 text-lg font-semibold">Today, 4:15 PM</div>
                    <div class="mt-3 flex -space-x-2">
                        @foreach ($team->take(4) as $m)
                            <span class="grid size-8 place-items-center rounded-full border-2 border-white text-[10px] font-semibold text-white" style="background: {{ $m->calendar_color }}">{{ $m->initials() }}</span>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- How it works --}}
    <section class="border-y border-zinc-900/5 bg-white">
        <div class="mx-auto grid max-w-6xl gap-8 px-5 py-12 md:grid-cols-3">
            @foreach ([['scissors', 'Choose your services', 'Combine a cut with a blowout or add a manicure. We add up the time for you.'], ['calendar', 'Pick a real free slot', 'Live availability for every stylist. No back-and-forth messages.'], ['mail', 'Get reminded', 'Confirmation right away, a reminder the day before, and a one-click reschedule link.']] as $i => [$icon, $t, $d])
                <div class="flex gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-600"><x-icon :name="$icon" /></span>
                    <div><div class="font-semibold">{{ $i + 1 }}. {{ $t }}</div><p class="mt-1 text-sm text-zinc-500">{{ $d }}</p></div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Services --}}
    <section id="services" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-24">
        <div class="max-w-xl">
            <div class="text-sm font-semibold tracking-widest text-brand-600 uppercase">Menu & prices</div>
            <h2 class="mt-3 font-display text-4xl font-semibold tracking-tight">Services</h2>
            <p class="mt-3 text-zinc-600">Transparent prices, no surprises. Every service includes a consultation with your stylist.</p>
        </div>
        <div x-data="{ tab: {{ $categories->first()?->id ?? 0 }} }" class="mt-10">
            <div class="flex flex-wrap gap-2">
                @foreach ($categories as $cat)
                    <button @click="tab = {{ $cat->id }}" class="rounded-full px-5 py-2 text-sm font-medium transition" :class="tab === {{ $cat->id }} ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 hover:bg-zinc-100'">{{ $cat->name }}</button>
                @endforeach
            </div>
            @foreach ($categories as $cat)
                <div x-show="tab === {{ $cat->id }}" @if (! $loop->first) x-cloak @endif class="mt-6 grid gap-4 md:grid-cols-2">
                    @foreach ($cat->services as $svc)
                        <div class="group flex items-start justify-between gap-6 rounded-2xl bg-white p-6 ring-1 ring-zinc-900/5 transition hover:ring-brand-300">
                            <div>
                                <div class="font-semibold">{{ $svc->name }}</div>
                                <p class="mt-1 text-sm text-zinc-500">{{ $svc->description }}</p>
                                <div class="mt-3 inline-flex items-center gap-1 text-xs text-zinc-400"><x-icon name="clock" class="size-3.5" /> {{ $svc->durationLabel() }}</div>
                            </div>
                            <div class="text-right">
                                <div class="font-display text-2xl font-semibold">{{ money($svc->price, 0) }}</div>
                                <a href="{{ route('book', ['service' => [$svc->id]]) }}" class="mt-3 inline-block text-sm font-medium text-brand-600 opacity-80 group-hover:opacity-100 hover:underline">Book →</a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </section>

    {{-- Team --}}
    <section id="team" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-24">
        <div class="max-w-xl">
            <div class="text-sm font-semibold tracking-widest text-brand-600 uppercase">The team</div>
            <h2 class="mt-3 font-display text-4xl font-semibold tracking-tight">Meet your stylists</h2>
        </div>
        <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($team as $m)
                <div class="rounded-2xl bg-white p-5 text-center ring-1 ring-zinc-900/5">
                    @if ($m->photo_path && file_exists(public_path($m->photo_path)))
                        <img src="{{ asset($m->photo_path) }}" alt="{{ $m->name }}" class="mx-auto size-24 rounded-full object-cover">
                    @else
                        <div class="mx-auto grid size-24 place-items-center rounded-full font-display text-3xl font-semibold text-white" style="background: linear-gradient(135deg, {{ $m->calendar_color }}, {{ $m->calendar_color }}bb)">{{ $m->initials() }}</div>
                    @endif
                    <div class="mt-4 font-semibold">{{ $m->name }}</div>
                    <div class="text-sm text-zinc-500">{{ $m->title }}</div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Reviews --}}
    @if ($testimonials->isNotEmpty())
        <section id="reviews" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-24">
            <div class="max-w-xl">
                <div class="text-sm font-semibold tracking-widest text-brand-600 uppercase">Reviews</div>
                <h2 class="mt-3 font-display text-4xl font-semibold tracking-tight">Loved by our clients</h2>
            </div>
            <div class="mt-10 grid gap-5 md:grid-cols-3">
                @foreach ($testimonials as $t)
                    <figure class="rounded-2xl bg-white p-6 ring-1 ring-zinc-900/5">
                        <div class="text-amber-500">{{ str_repeat('★', $t->rating) }}<span class="text-zinc-200">{{ str_repeat('★', 5 - $t->rating) }}</span></div>
                        <blockquote class="mt-4 text-zinc-700">“{{ $t->content }}”</blockquote>
                        <figcaption class="mt-4 text-sm font-semibold">{{ $t->display_name }}</figcaption>
                    </figure>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Gallery (only when images are uploaded) --}}
    @if ($gallery->isNotEmpty())
        <section class="mx-auto max-w-6xl px-5 pt-24">
            <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                @foreach ($gallery as $img)
                    <img src="{{ asset($img->image_path) }}" alt="{{ $img->caption }}" class="aspect-square w-full rounded-2xl object-cover">
                @endforeach
            </div>
        </section>
    @endif

    {{-- Visit --}}
    <section id="visit" class="mx-auto max-w-6xl scroll-mt-20 px-5 pt-24">
        <div class="grid overflow-hidden rounded-3xl bg-zinc-900 text-white md:grid-cols-2">
            <div class="p-10 md:p-14">
                <h2 class="font-display text-4xl font-semibold tracking-tight">Come say hi</h2>
                <div class="mt-8 space-y-4 text-zinc-300">
                    <div class="flex gap-3"><x-icon name="map-pin" class="size-5 shrink-0 text-brand-400" /> {{ $s('address') }}</div>
                    <div class="flex gap-3"><x-icon name="phone" class="size-5 shrink-0 text-brand-400" /> {{ $s('phone') }}</div>
                    <div class="flex gap-3"><x-icon name="mail" class="size-5 shrink-0 text-brand-400" /> {{ $s('email') }}</div>
                </div>
                <a href="{{ route('book') }}" class="btn mt-10 rounded-full bg-white px-7 py-3 text-base text-zinc-900 hover:bg-zinc-100">Book your visit</a>
            </div>
            <div class="bg-white/5 p-10 md:p-14">
                <div class="mb-4 text-sm font-semibold tracking-widest text-zinc-400 uppercase">Opening hours</div>
                <dl class="divide-y divide-white/10 text-sm">
                    @foreach ([1, 2, 3, 4, 5, 6, 0] as $d)
                        @php $h = $hours->firstWhere('weekday', $d); @endphp
                        <div @class(['flex justify-between py-3', 'font-semibold text-white' => now()->dayOfWeek === $d, 'text-zinc-300' => now()->dayOfWeek !== $d])>
                            <dt>{{ \App\Models\BusinessHour::DAYS[$d] }}</dt>
                            <dd>{{ $h && ! $h->is_closed ? $fmt($h->open_time).' – '.$fmt($h->close_time) : 'Closed' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        </div>
    </section>
</x-site-layout>
