<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Like;
use App\Models\Photo;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Statistik ringkas dan data terbaru untuk admin.
     */
    public function __invoke(): Response
    {
        return Inertia::render('admin/Dashboard', [
            'stats' => [
                'photos' => Photo::count(),
                'categories' => Category::count(),
                'likes' => Like::count(),
                'comments' => Comment::count(),
            ],
            'popularPhotos' => Photo::query()
                ->with('category:id,name')
                ->withCount('likes')
                ->orderByDesc('likes_count')
                ->orderByDesc('created_at')
                ->limit(5)
                ->get()
                ->map(fn (Photo $photo): array => [
                    'id' => $photo->id,
                    'title' => $photo->title,
                    'thumb_url' => $photo->thumb_url,
                    'category_name' => $photo->category?->name,
                    'likes_count' => $photo->likes_count,
                ]),
            'recentComments' => Comment::query()
                ->with('photo:id,title')
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (Comment $comment): array => [
                    'id' => $comment->id,
                    'name' => $comment->name,
                    'content' => $comment->content,
                    'created_at' => $comment->created_at?->toIso8601String(),
                    'photo_title' => $comment->photo?->title,
                ]),
        ]);
    }
}
