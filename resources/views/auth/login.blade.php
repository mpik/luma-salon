<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff login · {{ \App\Models\Setting::get('salon_name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="h-full font-sans antialiased">
<div class="grid min-h-full lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-zinc-900 lg:block">
        <div class="absolute inset-0 bg-gradient-to-br from-brand-600 via-brand-800 to-zinc-950"></div>
        <svg class="absolute inset-0 size-full opacity-15" viewBox="0 0 600 800" preserveAspectRatio="xMidYMid slice" fill="none"><circle cx="480" cy="140" r="220" stroke="white"/><circle cx="480" cy="140" r="160" stroke="white"/><circle cx="480" cy="140" r="100" stroke="white"/><circle cx="80" cy="720" r="260" stroke="white"/></svg>
        <div class="relative flex h-full flex-col justify-end p-12 text-white">
            <div class="font-display text-4xl font-semibold">{{ \App\Models\Setting::get('salon_name') }}</div>
            <p class="mt-3 max-w-md text-zinc-300">Bookings, schedules, payments and reports for your salon, all in one place.</p>
        </div>
    </div>
    <div class="flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm">
            <span class="grid size-11 place-items-center rounded-xl bg-brand-600 font-display text-xl font-semibold text-white">L</span>
            <h1 class="mt-6 text-2xl font-semibold tracking-tight">Sign in to your account</h1>
            <p class="mt-1 text-sm text-zinc-500">Staff area. Customers can <a href="{{ route('home') }}" class="font-medium text-brand-600 hover:underline">book online here</a>.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
                    @error('email')<p class="mt-1 text-sm text-rose-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label" for="password">Password</label>
                    <input id="password" name="password" type="password" required autocomplete="current-password" class="input">
                </div>
                <label class="flex items-center gap-2 text-sm text-zinc-600">
                    <input type="checkbox" name="remember" class="rounded border-zinc-300 text-brand-600"> Remember me
                </label>
                <button class="btn-primary w-full py-2.5">Sign in</button>
            </form>

            @if (config('salon.demo_mode'))
                <div class="mt-8 rounded-lg border border-dashed border-zinc-300 bg-zinc-50 p-4 text-sm">
                    <div class="mb-2 font-medium text-zinc-700">Demo accounts (password: <code>password</code>)</div>
                    <div class="space-y-1">
                        @foreach (['owner@lumasalon.test' => 'Owner', 'frontdesk@lumasalon.test' => 'Receptionist', 'maya@lumasalon.test' => 'Stylist'] as $email => $role)
                            <button type="button" onclick="document.getElementById('email').value='{{ $email }}';document.getElementById('password').value='password'" class="flex w-full justify-between rounded px-2 py-1 text-left hover:bg-white">
                                <span class="text-zinc-600">{{ $email }}</span><span class="text-zinc-400">{{ $role }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
</body>
</html>
