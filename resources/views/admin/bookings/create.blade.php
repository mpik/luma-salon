<x-admin-layout title="New booking">
    <x-page-header title="New booking" subtitle="For phone calls and walk-ins. Minimum-notice rules don't apply here." />
    <x-errors />
    @include('booking._wizard', ['action' => route('admin.bookings.store'), 'isAdmin' => true])
</x-admin-layout>
