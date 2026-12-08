<x-admin-layout title="Dashboard">
    <x-page-header title="Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 17 ? 'afternoon' : 'evening') }}, {{ Str::before(auth()->user()->name, ' ') }}" subtitle="Here's what's happening at the salon today." />
    <div class="card p-6 text-sm text-zinc-500">Dashboard widgets coming in the reports phase.</div>
</x-admin-layout>
