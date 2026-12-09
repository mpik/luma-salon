@php $s = fn ($k) => \App\Models\Setting::get($k); @endphp
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ $s('salon_name') }}</title>
    <meta name="description" content="{{ $s('tagline') }}. Book your hair, nail and spa appointment online in under a minute.">
    <meta property="og:title" content="{{ $s('salon_name') }}">
    <meta property="og:description" content="{{ $s('tagline') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-canvas font-sans text-zinc-900">
    @if (config('salon.demo_mode'))
        <div class="px-4 pt-3 text-center text-xs text-zinc-500">
            <span class="inline-flex items-center gap-2 rounded-full bg-white px-3 py-1 shadow-(--shadow-panel)"><span class="size-1.5 rounded-full bg-amber-500"></span>Portfolio demo · fictional salon · <a href="{{ route('login') }}" class="font-medium text-zinc-900 underline underline-offset-2">open the admin panel</a></span>
        </div>
    @endif
    <header x-data="{ open: false }" class="sticky top-0 z-40 bg-canvas/85 backdrop-blur-md">
        <div class="mx-auto flex h-20 max-w-6xl items-center gap-3 px-5">
            <a href="{{ route('home') }}" class="flex h-12 shrink-0 items-center gap-2.5 rounded-full bg-white pr-4 pl-1.5 shadow-(--shadow-panel)">
                <span class="grid size-9 place-items-center rounded-full bg-brand-50 text-brand-600"><x-icon name="scissors" class="size-[18px]" /></span>
                <span class="hidden text-[15px] font-medium tracking-tight whitespace-nowrap sm:inline">{{ $s('salon_name') }}</span>
            </a>
            <nav class="mx-auto hidden items-center gap-1 rounded-full bg-white p-1.5 text-sm shadow-(--shadow-panel) md:flex">
                @foreach (['services' => 'Services', 'team' => 'Team', 'reviews' => 'Reviews', 'visit' => 'Visit'] as $id => $label)
                    <a href="{{ route('home') }}#{{ $id }}" class="rounded-full px-4 py-2 text-zinc-600 transition-colors hover:bg-zinc-100 hover:text-zinc-900">{{ $label }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-2 md:ml-0">
                <a href="{{ route('book') }}" class="btn-primary h-12 px-6">Book now</a>
                <button @click="open = !open" class="grid size-12 place-items-center rounded-full bg-white shadow-(--shadow-panel) md:hidden" aria-label="Menu"><x-icon name="menu" class="size-5" /></button>
            </div>
        </div>
        <nav x-show="open" x-cloak class="mx-5 mb-3 rounded-3xl bg-white p-2 text-sm shadow-(--shadow-float) md:hidden">
            @foreach (['services' => 'Services', 'team' => 'Team', 'reviews' => 'Reviews', 'visit' => 'Visit'] as $id => $label)
                <a href="{{ route('home') }}#{{ $id }}" @click="open = false" class="block rounded-2xl px-4 py-3 hover:bg-zinc-50">{{ $label }}</a>
            @endforeach
        </nav>
    </header>

    {{ $slot }}

    <footer class="mx-auto mt-6 max-w-6xl px-5 pb-8">
        <div class="panel flex flex-col gap-6 p-8 md:flex-row md:items-start md:justify-between">
            <div>
                <div class="text-lg font-medium tracking-tight">{{ $s('salon_name') }}</div>
                <p class="mt-2 max-w-sm text-sm text-zinc-500">{{ $s('tagline') }}. Book online 24/7, get reminders, and reschedule with one click.</p>
            </div>
            <div class="flex gap-12 text-sm">
                <div><div class="eyebrow mb-3">Visit</div><p class="text-zinc-600">{{ $s('address') }}</p><p class="mt-1 text-zinc-600">{{ $s('phone') }}</p></div>
                <div><div class="eyebrow mb-3">Links</div>
                    <a href="{{ route('book') }}" class="block py-0.5 text-zinc-600 hover:text-zinc-900">Book</a>
                    <a href="{{ route('home') }}#services" class="block py-0.5 text-zinc-600 hover:text-zinc-900">Prices</a>
                    <a href="{{ route('login') }}" class="block py-0.5 text-zinc-600 hover:text-zinc-900">Staff login</a>
                </div>
            </div>
        </div>
        <div class="py-5 text-center text-xs text-zinc-500">© {{ date('Y') }} {{ $s('salon_name') }} · demo project</div>
    </footer>
</body>
</html>
