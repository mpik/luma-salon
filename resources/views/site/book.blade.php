<x-site-layout title="Book an appointment">
    <section class="mx-auto max-w-6xl px-5 py-12">
        <h1 class="font-display text-4xl font-semibold tracking-tight">Book an appointment</h1>
        <p class="mt-2 text-zinc-600">Live availability. You'll get a confirmation email right away.</p>
        @if (session('error'))
            <div class="mt-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif
        <x-errors />
        <div class="mt-8">
            @include('booking._wizard', ['action' => route('book.store'), 'isAdmin' => false])
        </div>
    </section>
</x-site-layout>
