<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Photo;
use Inertia\Inertia;
use Inertia\Response;

class GalleryController extends Controller
{
    /**
     * Tampilkan galeri foto publik.
     */
    public function index(): Response
    {
        $photos = Photo::query()
            ->with('category:id,name,slug')
            ->withCount(['likes', 'comments'])
            ->orderByDesc('event_date')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (Photo $photo): array => [
                'id' => $photo->id,
                'title' => $photo->title,
                'description' => $photo->description,
                'image_url' => $photo->image_url,
                'thumb_url' => $photo->thumb_url,
                'event_date' => $photo->event_date?->toDateString(),
                'category_id' => $photo->category_id,
                'category_name' => $photo->category?->name,
                'likes_count' => $photo->likes_count,
                'comments_count' => $photo->comments_count,
            ]);

        return Inertia::render('Gallery', [
            'photos' => $photos,
            'categories' => Category::query()
                ->withCount('photos')
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
            'stats' => [
                'photos' => Photo::count(),
                'categories' => Category::count(),
                'likes' => Like::count(),
                'comments' => Comment::count(),
            ],
        ]);
    }
}
