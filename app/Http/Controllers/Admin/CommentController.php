<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CommentController extends Controller
{
    /**
     * Semua komentar untuk dimoderasi.
     */
    public function index(): Response
    {
        return Inertia::render('admin/Comments', [
            'comments' => Comment::query()
                ->with('photo:id,title')
                ->latest()
                ->limit(200)
                ->get()
                ->map(fn (Comment $comment): array => [
                    'id' => $comment->id,
                    'name' => $comment->name,
                    'content' => $comment->content,
                    'created_at' => $comment->created_at?->toIso8601String(),
                    'photo_id' => $comment->photo_id,
                    'photo_title' => $comment->photo?->title,
                ]),
            'total' => Comment::count(),
        ]);
    }

    /**
     * Hapus komentar yang tidak pantas.
     */
    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Komentar berhasil dihapus.',
        ]);

        return back();
    }
}
