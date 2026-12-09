<x-admin-layout :title="$service->exists ? 'Edit service' : 'New service'">
    <x-page-header :title="$service->exists ? 'Edit '.$service->name : 'New service'" />
    <x-errors />

    <form method="POST" action="{{ $service->exists ? route('admin.services.update', $service) : route('admin.services.store') }}" class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        @csrf
        @if ($service->exists) @method('PUT') @endif

        <div class="card space-y-5 p-6 lg:col-span-2">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="label" for="name">Service name</label>
                    <input id="name" name="name" value="{{ old('name', $service->name) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="category_id">Category</label>
                    <select id="category_id" name="category_id" class="input">
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected(old('category_id', $service->category_id) == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="price">Price ({{ \App\Models\Setting::get('currency_symbol') }})</label>
                    <input id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $service->price) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="duration_min">Duration (minutes)</label>
                    <input id="duration_min" name="duration_min" type="number" min="5" step="5" value="{{ old('duration_min', $service->duration_min) }}" class="input" required>
                </div>
                <div>
                    <label class="label" for="buffer_min">Cleanup buffer after (minutes)</label>
                    <input id="buffer_min" name="buffer_min" type="number" min="0" step="5" value="{{ old('buffer_min', $service->buffer_min) }}" class="input">
                    <p class="mt-1 text-xs text-zinc-500">Blocks the stylist's calendar but is not shown to customers.</p>
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="description">Description (shown on the website)</label>
                    <textarea id="description" name="description" rows="3" class="input">{{ old('description', $service->description) }}</textarea>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active)) class="rounded border-zinc-300 text-brand-600"> Active (bookable online)
            </label>
        </div>

        <div class="card p-6">
            <h3 class="font-semibold">Who can perform it?</h3>
            <p class="mb-4 text-sm text-zinc-500">Only these staff appear when a customer books this service.</p>
            @php $selected = old('staff_ids', $service->exists ? $service->staff->pluck('id')->all() : []); @endphp
            <div class="space-y-2">
                @foreach ($staff as $s)
                    <label class="flex items-center gap-3 rounded-lg border border-zinc-200 px-3 py-2 text-sm hover:bg-zinc-50">
                        <input type="checkbox" name="staff_ids[]" value="{{ $s->id }}" @checked(in_array($s->id, $selected)) class="rounded border-zinc-300 text-brand-600">
                        <span class="size-2.5 rounded-full" style="background: {{ $s->calendar_color }}"></span>
                        {{ $s->name }}
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex gap-2 lg:col-span-3">
            <button class="btn-primary">Save service</button>
            <a href="{{ route('admin.services.index') }}" class="btn-secondary">Cancel</a>
        </div>
    </form>
</x-admin-layout>
