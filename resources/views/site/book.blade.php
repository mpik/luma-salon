<x-site-layout title="Book an appointment">
    <section class="mx-auto max-w-6xl px-5 pt-2 pb-12">
        <div class="panel px-8 py-7">
            <h1 class="text-[32px] leading-tight font-normal tracking-tight">Book an appointment</h1>
            <p class="mt-1 text-sm text-zinc-500">Live availability. You'll get a confirmation email right away.</p>
        </div>
        @if (session('error'))
            <div class="mt-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('error') }}</div>
        @endif
        <x-errors />
        <div class="mt-4">
            @include('booking._wizard', ['action' => route('book.store'), 'isAdmin' => false])
        </div>
    </section>
</x-site-layout>
