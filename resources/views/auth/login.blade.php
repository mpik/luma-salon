<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Staff login · {{ \App\Models\Setting::get('salon_name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="h-full bg-canvas font-sans">
<div class="grid min-h-full gap-4 p-4 lg:grid-cols-[minmax(0,1fr)_520px]">
    <div class="panel relative hidden flex-col justify-between overflow-hidden p-10 lg:flex">
        <div class="flex items-center gap-2.5">
            <span class="grid size-10 place-items-center rounded-full bg-brand-50 text-brand-600"><x-icon name="scissors" class="size-5" /></span>
            <span class="text-[15px] font-medium">{{ \App\Models\Setting::get('salon_name') }}</span>
        </div>
        <div class="mx-auto w-full max-w-md space-y-2">
            @foreach ([['9:00 AM', 'Women\'s Haircut & Style', 'Maya Chen', 'Completed', 'emerald'], ['10:30 AM', 'Gel Manicure', 'Aisha Brooks', 'Confirmed', 'brand'], ['11:15 AM', 'Balayage', 'Jordan Reyes', 'Confirmed', 'brand'], ['1:00 PM', 'Signature Facial', 'Sofia Martins', 'Pending', 'amber']] as [$t, $svc, $who, $st, $c])
                <div class="flex items-center gap-4 rounded-2xl bg-white px-4 py-3 ring-1 ring-zinc-200/70">
                    <span class="w-16 text-sm text-zinc-500 tabular-nums">{{ $t }}</span>
                    <div class="min-w-0 flex-1"><div class="truncate text-sm font-medium">{{ $svc }}</div><div class="text-xs text-zinc-500">with {{ $who }}</div></div>
                    <x-badge :color="$c">{{ $st }}</x-badge>
                </div>
            @endforeach
        </div>
        <div>
            <h2 class="max-w-md text-4xl leading-tight font-normal tracking-[-0.02em]">The whole salon day, <span class="text-zinc-500">in one calm screen.</span></h2>
            <p class="mt-3 max-w-md text-zinc-500">Bookings, schedules, checkout and reports for one salon.</p>
        </div>
    </div>
    <div class="panel flex items-center justify-center px-6 py-12">
        <div class="w-full max-w-sm">
            <h1 class="text-3xl font-normal tracking-tight">Sign in</h1>
            <p class="mt-1 text-sm text-zinc-500">Staff area. Customers can <a href="{{ route('home') }}" class="text-brand-600 hover:underline">book online here</a>.</p>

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
                <button class="btn-primary w-full py-3">Sign in</button>
            </form>

            @if (config('salon.demo_mode'))
                <div class="mt-8 rounded-2xl bg-zinc-50 p-4 text-sm ring-1 ring-zinc-100">
                    <div class="mb-2 font-medium text-zinc-700">Demo accounts (password: <code>password</code>)</div>
                    <div class="space-y-1">
                        @foreach (['owner@lumasalon.test' => 'Owner', 'frontdesk@lumasalon.test' => 'Receptionist', 'maya@lumasalon.test' => 'Stylist'] as $email => $role)
                            <button type="button" onclick="document.getElementById('email').value='{{ $email }}';document.getElementById('password').value='password'" class="flex w-full cursor-pointer justify-between rounded-xl px-3 py-2 text-left transition-colors hover:bg-white">
                                <span class="text-zinc-600">{{ $email }}</span><span class="text-zinc-500">{{ $role }}</span>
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
