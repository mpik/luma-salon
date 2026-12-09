<x-admin-layout :title="$account->exists ? 'Edit account' : 'New account'">
    <x-page-header :title="$account->exists ? 'Edit '.$account->name : 'New account'" />
    <x-errors />

    <form method="POST" action="{{ $account->exists ? route('admin.users.update', $account) : route('admin.users.store') }}" class="card max-w-2xl space-y-5 p-6" x-data="{ role: '{{ old('role', $account->role) }}' }">
        @csrf
        @if ($account->exists) @method('PUT') @endif
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div><label class="label">Name</label><input name="name" value="{{ old('name', $account->name) }}" class="input" required></div>
            <div><label class="label">Email</label><input name="email" type="email" value="{{ old('email', $account->email) }}" class="input" required></div>
            <div>
                <label class="label">Role</label>
                <select name="role" x-model="role" class="input" @disabled($account->is(auth()->user()))>
                    <option value="owner">Owner</option><option value="receptionist">Receptionist</option><option value="stylist">Stylist</option>
                </select>
            </div>
            <div x-show="role === 'stylist'">
                <label class="label">Staff profile</label>
                <select name="staff_id" class="input">
                    <option value="">Select…</option>
                    @foreach ($staff as $s)<option value="{{ $s->id }}" @selected(old('staff_id', $account->staff_id) == $s->id)>{{ $s->name }}</option>@endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="label">{{ $account->exists ? 'New password (leave empty to keep)' : 'Password' }}</label>
                <input name="password" type="password" class="input" autocomplete="new-password" {{ $account->exists ? '' : 'required' }}>
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $account->is_active)) class="rounded border-zinc-300 text-brand-600"> Account active</label>
        <div class="flex gap-2"><button class="btn-primary">Save</button><a href="{{ route('admin.users.index') }}" class="btn-secondary">Cancel</a></div>
    </form>
</x-admin-layout>
