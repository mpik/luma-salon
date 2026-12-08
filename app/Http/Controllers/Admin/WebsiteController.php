<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use App\Models\Testimonial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Landing-page content: reviews and gallery photos.
 * Uploads go straight to public/uploads so they work on hosts without symlinks.
 */
class WebsiteController extends Controller
{
    public function edit(): View
    {
        return view('admin.website.edit', [
            'testimonials' => Testimonial::latest()->get(),
            'gallery' => GalleryImage::orderBy('sort_order')->get(),
        ]);
    }

    public function storeTestimonial(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'display_name' => ['required', 'string', 'max:100'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'content' => ['required', 'string', 'max:600'],
        ]);
        Testimonial::create($data + ['is_published' => true]);

        return back()->with('success', 'Review added to the website.');
    }

    public function toggleTestimonial(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->update(['is_published' => ! $testimonial->is_published]);

        return back()->with('success', $testimonial->is_published ? 'Review published.' : 'Review hidden.');
    }

    public function destroyTestimonial(Testimonial $testimonial): RedirectResponse
    {
        $testimonial->delete();

        return back()->with('success', 'Review deleted.');
    }

    public function storeImage(Request $request): RedirectResponse
    {
        $request->validate([
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'caption' => ['nullable', 'string', 'max:150'],
        ]);

        $dir = public_path('uploads/gallery');
        File::ensureDirectoryExists($dir);
        $name = Str::random(20).'.'.$request->file('image')->extension();
        $request->file('image')->move($dir, $name);

        GalleryImage::create(['image_path' => 'uploads/gallery/'.$name, 'caption' => $request->input('caption'), 'sort_order' => GalleryImage::max('sort_order') + 1]);

        return back()->with('success', 'Photo uploaded.');
    }

    public function destroyImage(GalleryImage $image): RedirectResponse
    {
        File::delete(public_path($image->image_path));
        $image->delete();

        return back()->with('success', 'Photo removed.');
    }
}
