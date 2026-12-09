<x-admin-layout title="Website content">
    <x-page-header title="Website content" subtitle="Reviews and photos shown on the public landing page.">
        <x-slot:actions><a href="{{ route('home') }}" target="_blank" class="btn-secondary"><x-icon name="globe" class="size-4" /> Open website</a></x-slot:actions>
    </x-page-header>
    <x-errors />
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="card overflow-hidden lg:col-span-2">
            <div class="border-b border-zinc-100 px-5 py-3 font-semibold">Reviews</div>
            <ul class="divide-y divide-zinc-100">
                @foreach ($testimonials as $t)
                    <li class="flex items-start gap-4 px-5 py-4">
                        <div class="flex-1 text-sm">
                            <div class="flex items-center gap-2"><span class="font-medium">{{ $t->display_name }}</span><span class="text-amber-500">{{ str_repeat('★', $t->rating) }}</span>@unless ($t->is_published)<x-badge>Hidden</x-badge>@endunless</div>
                            <p class="mt-1 text-zinc-600">{{ $t->content }}</p>
                        </div>
                        <form method="POST" action="{{ route('admin.testimonials.toggle', $t) }}">@csrf @method('PATCH')<button class="btn-secondary btn-sm">{{ $t->is_published ? 'Hide' : 'Publish' }}</button></form>
                        <form method="POST" action="{{ route('admin.testimonials.destroy', $t) }}" onsubmit="return confirm('Delete review?')">@csrf @method('DELETE')<button class="p-1.5 text-zinc-500 hover:text-rose-600"><x-icon name="trash" class="size-4" /></button></form>
                    </li>
                @endforeach
            </ul>
            <form method="POST" action="{{ route('admin.testimonials.store') }}" class="grid gap-3 border-t border-zinc-100 bg-zinc-50/50 p-5 sm:grid-cols-4">
                @csrf
                <input name="display_name" placeholder="Name, e.g. Anna K." class="input sm:col-span-3" required>
                <select name="rating" class="input">@for ($i = 5; $i >= 1; $i--)<option value="{{ $i }}">{{ $i }} ★</option>@endfor</select>
                <textarea name="content" rows="2" placeholder="What the client said" class="input sm:col-span-4" required></textarea>
                <div><button class="btn-primary">Add review</button></div>
            </form>
        </div>
        <div class="card p-5">
            <div class="mb-3 font-semibold">Gallery photos</div>
            <div class="grid grid-cols-2 gap-2">
                @forelse ($gallery as $img)
                    <div class="group relative">
                        <img src="{{ asset($img->image_path) }}" class="aspect-square w-full rounded-lg object-cover" alt="">
                        <form method="POST" action="{{ route('admin.gallery.destroy', $img) }}" class="absolute top-1 right-1 hidden group-hover:block">@csrf @method('DELETE')<button class="rounded-full bg-white p-1 shadow"><x-icon name="x" class="size-4" /></button></form>
                    </div>
                @empty
                    <p class="col-span-2 text-sm text-zinc-500">No photos yet. The gallery section stays hidden until you add some.</p>
                @endforelse
            </div>
            <form method="POST" action="{{ route('admin.gallery.store') }}" enctype="multipart/form-data" class="mt-4 space-y-2 border-t border-zinc-100 pt-4">
                @csrf
                <input type="file" name="image" accept="image/*" class="block w-full text-sm" required>
                <input name="caption" placeholder="Caption (optional)" class="input">
                <button class="btn-secondary w-full">Upload photo</button>
                <p class="text-xs text-zinc-500">JPG, PNG or WebP, max 2 MB.</p>
            </form>
        </div>
    </div>
</x-admin-layout>
