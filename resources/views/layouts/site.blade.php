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
<body class="bg-[#faf7f5] font-sans text-zinc-900 antialiased">
    @if (config('salon.demo_mode'))
        <div class="bg-zinc-900 px-4 py-2 text-center text-xs text-zinc-300">
            Portfolio demo · fictional salon · <a href="{{ route('login') }}" class="font-medium text-white underline underline-offset-2">open the admin panel</a> (demo logins on the sign-in page)
        </div>
    @endif
    <header x-data="{ open: false }" class="sticky top-0 z-40 border-b border-zinc-900/5 bg-[#faf7f5]/85 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-5">
            <a href="{{ route('home') }}" class="flex items-center gap-2">
                <span class="grid size-9 place-items-center rounded-full bg-brand-600 font-display text-lg font-semibold text-white">L</span>
                <span class="hidden font-display text-lg font-semibold tracking-tight whitespace-nowrap sm:inline">{{ $s('salon_name') }}</span>
            </a>
            <nav class="hidden items-center gap-8 text-sm font-medium text-zinc-600 md:flex">
                <a href="{{ route('home') }}#services" class="hover:text-zinc-900">Services</a>
                <a href="{{ route('home') }}#team" class="hover:text-zinc-900">Team</a>
                <a href="{{ route('home') }}#reviews" class="hover:text-zinc-900">Reviews</a>
                <a href="{{ route('home') }}#visit" class="hover:text-zinc-900">Visit</a>
            </nav>
            <div class="flex items-center gap-2">
                <a href="{{ route('book') }}" class="btn-primary rounded-full px-5 whitespace-nowrap">Book now</a>
                <button @click="open = !open" class="p-2 md:hidden"><x-icon name="menu" class="size-6" /></button>
            </div>
        </div>
        <nav x-show="open" x-cloak class="border-t border-zinc-200 px-5 py-3 text-sm font-medium md:hidden">
            @foreach (['services' => 'Services', 'team' => 'Team', 'reviews' => 'Reviews', 'visit' => 'Visit'] as $id => $label)
                <a href="{{ route('home') }}#{{ $id }}" @click="open = false" class="block py-2">{{ $label }}</a>
            @endforeach
        </nav>
    </header>

    {{ $slot }}

    <footer class="mt-24 bg-zinc-950 text-zinc-400">
        <div class="mx-auto grid max-w-6xl gap-10 px-5 py-14 md:grid-cols-4">
            <div class="md:col-span-2">
                <div class="font-display text-xl font-semibold text-white">{{ $s('salon_name') }}</div>
                <p class="mt-3 max-w-sm text-sm">{{ $s('tagline') }}. Book online 24/7, get reminders, and reschedule with one click.</p>
            </div>
            <div class="text-sm">
                <div class="mb-3 font-semibold text-white">Visit</div>
                <p>{{ $s('address') }}</p>
                <p class="mt-2">{{ $s('phone') }}<br>{{ $s('email') }}</p>
            </div>
            <div class="text-sm">
                <div class="mb-3 font-semibold text-white">Links</div>
                <a href="{{ route('book') }}" class="block py-1 hover:text-white">Book an appointment</a>
                <a href="{{ route('home') }}#services" class="block py-1 hover:text-white">Prices</a>
                <a href="{{ route('login') }}" class="block py-1 hover:text-white">Staff login</a>
            </div>
        </div>
        <div class="border-t border-white/10 py-5 text-center text-xs">© {{ date('Y') }} {{ $s('salon_name') }}. All rights reserved.</div>
    </footer>
</body>
</html>
