<!DOCTYPE html>
<html lang="en" class="h-full bg-canvas">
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
        ['Website content', 'admin.website.edit', 'pencil', ['owner']],
        ['Salon settings', 'admin.settings.edit', 'cog', ['owner']],
        ['User accounts', 'admin.users.index', 'shield', ['owner']],
    ];
    $isActive = fn (string $route) => request()->routeIs(Str::endsWith($route, ['.index', '.edit']) ? Str::beforeLast($route, '.').'.*' : $route);
    $visible = fn ($items) => collect($items)->filter(fn ($i) => in_array($user->role, $i[3]) && Route::has($i[1]));
@endphp
<div x-data="{ more: false }" class="min-h-full">
    {{-- Top bar: logo pill · centered pill nav · user pill --}}
    <header class="sticky top-0 z-30 bg-canvas/85 backdrop-blur-md">
        <div class="mx-auto flex h-20 max-w-[1600px] items-center gap-3 px-4 sm:px-6">
            <a href="{{ route('admin.dashboard') }}" class="flex h-12 shrink-0 items-center gap-2.5 rounded-full bg-white pr-4 pl-1.5 shadow-(--shadow-panel)">
                <span class="grid size-9 place-items-center rounded-full bg-brand-50 text-brand-600"><x-icon name="scissors" class="size-[18px]" /></span>
                <span class="hidden text-[15px] font-medium tracking-tight sm:block">{{ \App\Models\Setting::get('salon_name') }}</span>
            </a>

            <nav class="mx-auto flex min-w-0 items-center gap-1 overflow-x-auto rounded-full bg-white p-1.5 shadow-(--shadow-panel) [scrollbar-width:none]">
                @foreach ($visible($nav) as [$label, $route, $icon])
                    <a href="{{ route($route) }}" @class([
                        'rounded-full px-4 py-2 text-sm whitespace-nowrap transition-colors duration-150',
                        'bg-brand-600 text-white shadow-sm' => $isActive($route),
                        'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900' => ! $isActive($route),
                    ])>{{ $label }}</a>
                @endforeach
                @foreach ($visible($setup) as [$label, $route, $icon])
                    <a href="{{ route($route) }}" @class([
                        'rounded-full px-4 py-2 text-sm whitespace-nowrap lg:hidden',
                        'bg-brand-600 text-white' => $isActive($route),
                        'text-zinc-600 hover:bg-zinc-100' => ! $isActive($route),
                    ])>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="hidden h-12 shrink-0 items-center gap-2 rounded-full bg-white px-4 text-sm text-zinc-600 shadow-(--shadow-panel) xl:flex">
                <x-icon name="calendar" class="size-4 text-zinc-500" />
                <span class="tabular-nums">{{ now()->format('D, M j') }}</span>
            </div>
            <div class="flex h-12 shrink-0 items-center gap-2.5 rounded-full bg-white pr-1.5 pl-1.5 shadow-(--shadow-panel) sm:pr-2">
                <span class="grid size-9 place-items-center rounded-full bg-gradient-to-br from-amber-200 to-rose-300 text-sm font-medium text-rose-900">{{ Str::upper(Str::substr($user->name, 0, 1)) }}</span>
                <div class="hidden leading-tight md:block">
                    <div class="text-sm font-medium text-zinc-900">{{ $user->name }}</div>
                    <div class="text-xs capitalize text-zinc-500">{{ $user->role === 'receptionist' ? 'Front desk' : $user->role }}</div>
                </div>
                <form method="POST" action="{{ route('logout') }}" class="md:ml-1">
                    @csrf
                    <button class="grid size-9 cursor-pointer place-items-center rounded-full text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-900" title="Log out" aria-label="Log out"><x-icon name="logout" class="size-[18px]" /></button>
                </form>
            </div>
        </div>
    </header>

    <div class="mx-auto flex max-w-[1600px] gap-6 px-4 pb-10 sm:px-6">
        {{-- Icon rail --}}
        <aside class="sticky top-24 hidden h-[calc(100vh-7rem)] w-14 shrink-0 flex-col items-center justify-between lg:flex">
            <div class="flex flex-col items-center gap-1 rounded-full bg-white p-1.5 shadow-(--shadow-panel)">
                <a href="{{ route('home') }}" target="_blank" class="group relative grid size-11 place-items-center rounded-full text-zinc-500 transition-colors hover:bg-zinc-100 hover:text-zinc-900" aria-label="View website">
                    <x-icon name="globe" class="size-5" />
                    <span class="pointer-events-none absolute left-14 rounded-lg bg-zinc-900 px-2.5 py-1 text-xs whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100">View website</span>
                </a>
            </div>
            @if ($visible($setup)->isNotEmpty())
                <div class="flex flex-col items-center gap-1 rounded-full bg-white p-1.5 shadow-(--shadow-panel)">
                    @foreach ($visible($setup) as [$label, $route, $icon])
                        <a href="{{ route($route) }}" aria-label="{{ $label }}" @class([
                            'group relative grid size-11 place-items-center rounded-full transition-colors duration-150',
                            'bg-brand-600 text-white shadow-sm' => $isActive($route),
                            'text-zinc-500 hover:bg-zinc-100 hover:text-zinc-900' => ! $isActive($route),
                        ])>
                            <x-icon :name="$icon" class="size-5" />
                            <span class="pointer-events-none absolute left-14 z-10 rounded-lg bg-zinc-900 px-2.5 py-1 text-xs whitespace-nowrap text-white opacity-0 transition-opacity group-hover:opacity-100">{{ $label }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
            <div class="flex flex-col items-center rounded-full bg-white p-1.5 shadow-(--shadow-panel)">
                <span class="grid size-11 place-items-center rounded-full text-xs font-medium text-zinc-500" title="Demo build">v1</span>
            </div>
        </aside>

        <main class="min-w-0 flex-1">
            @if (session('success'))
                <div class="mb-4 flex items-center gap-2.5 rounded-2xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-100">
                    <span class="grid size-6 place-items-center rounded-full bg-emerald-500 text-white"><x-icon name="check" class="size-3.5" /></span> {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 rounded-2xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-100">{{ session('error') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
</div>
@stack('scripts')
</body>
</html>
