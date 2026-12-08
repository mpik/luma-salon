<!DOCTYPE html>
<html lang="en" class="h-full bg-zinc-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ isset($title) ? $title.' · ' : '' }}{{ \App\Models\Setting::get('salon_name') }} Admin</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full font-sans text-zinc-900 antialiased">
@php
    $user = auth()->user();
    $nav = [
        ['Dashboard', 'admin.dashboard', 'home', ['owner', 'receptionist', 'stylist']],
        ['Calendar', 'admin.calendar', 'calendar', ['owner', 'receptionist', 'stylist']],
        ['Bookings', 'admin.bookings.index', 'list', ['owner', 'receptionist', 'stylist']],
        ['Customers', 'admin.customers.index', 'users', ['owner', 'receptionist']],
        ['Invoices', 'admin.invoices.index', 'receipt', ['owner', 'receptionist']],
        ['Reports', 'admin.reports.index', 'chart', ['owner']],
    ];
    $setup = [
        ['Services', 'admin.services.index', 'scissors', ['owner']],
        ['Staff & schedules', 'admin.staff.index', 'user-group', ['owner']],
        ['Opening hours', 'admin.hours.edit', 'clock', ['owner']],
        ['Website content', 'admin.website.edit', 'globe', ['owner']],
        ['Salon settings', 'admin.settings.edit', 'cog', ['owner']],
        ['User accounts', 'admin.users.index', 'shield', ['owner']],
    ];
    $isActive = fn (string $route) => request()->routeIs(Str::endsWith($route, ['.index', '.edit']) ? Str::beforeLast($route, '.').'.*' : $route);
    $visible = fn ($items) => collect($items)->filter(fn ($i) => in_array($user->role, $i[3]) && Route::has($i[1]));
@endphp
<div x-data class="min-h-full">
    {{-- Sidebar --}}
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 hidden w-64 flex-col border-r border-zinc-200 bg-white lg:flex">
        <div class="flex h-16 items-center gap-2 border-b border-zinc-100 px-5">
            <span class="grid size-9 place-items-center rounded-lg bg-brand-600 font-display text-lg font-semibold text-white">L</span>
            <div class="leading-tight">
                <div class="font-display text-[15px] font-semibold">{{ \App\Models\Setting::get('salon_name') }}</div>
                <div class="text-xs text-zinc-500">Management</div>
            </div>
        </div>
        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-5">
            <div class="space-y-1">
                @foreach ($visible($nav) as [$label, $route, $icon])
                    <x-nav-link :href="route($route)" :icon="$icon" :active="$isActive($route)">{{ $label }}</x-nav-link>
                @endforeach
            </div>
            @if ($visible($setup)->isNotEmpty())
                <div>
                    <div class="px-3 pb-2 text-xs font-semibold tracking-wide text-zinc-400 uppercase">Setup</div>
                    <div class="space-y-1">
                        @foreach ($visible($setup) as [$label, $route, $icon])
                            <x-nav-link :href="route($route)" :icon="$icon" :active="$isActive($route)">{{ $label }}</x-nav-link>
                        @endforeach
                    </div>
                </div>
            @endif
        </nav>
        <div class="border-t border-zinc-100 p-3">
            <a href="{{ route('home') }}" target="_blank" class="flex items-center gap-3 rounded-lg px-3 py-2 text-sm text-zinc-600 hover:bg-zinc-100">
                <x-icon name="globe" class="size-5 text-zinc-400" /> View website
            </a>
        </div>
    </aside>

    <div class="lg:pl-64">
        {{-- Top bar --}}
        <header class="sticky top-0 z-30 flex h-16 items-center gap-4 border-b border-zinc-200 bg-white/90 px-4 backdrop-blur sm:px-6">
            <button type="button" class="-m-2 p-2 text-zinc-500 lg:hidden" onclick="document.getElementById('sidebar').classList.toggle('hidden'); document.getElementById('sidebar').classList.toggle('flex')">
                <x-icon name="menu" class="size-6" />
            </button>
            <div class="flex-1 text-sm text-zinc-500">{{ now()->format('l, F j, Y') }}</div>
            <div class="flex items-center gap-3">
                <div class="hidden text-right sm:block">
                    <div class="text-sm font-medium text-zinc-900">{{ $user->name }}</div>
                    <div class="text-xs capitalize text-zinc-500">{{ $user->role }}</div>
                </div>
                <span class="grid size-9 place-items-center rounded-full bg-zinc-900 text-sm font-semibold text-white">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="rounded-lg p-2 text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900" title="Log out"><x-icon name="logout" /></button>
                </form>
            </div>
        </header>

        <main class="px-4 py-8 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-6 flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    <x-icon name="check" class="size-5" /> {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
