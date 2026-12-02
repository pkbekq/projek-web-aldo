<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Photo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PhotoCommentController extends Controller
{
    /**
     * Daftar komentar terbaru untuk sebuah foto.
     */
    public function index(Photo $photo): JsonResponse
    {
        $comments = $photo->comments()
            ->latest()
            ->limit(100)
            ->get()
            ->map(fn (Comment $comment): array => [
                'id' => $comment->id,
                'name' => $comment->name,
                'content' => $comment->content,
                'created_at' => $comment->created_at?->toIso8601String(),
            ]);

        return response()->json([
            'comments' => $comments,
            'count' => $photo->comments()->count(),
        ]);
    }

    /**
     * Simpan komentar baru (tanpa login).
     */
    public function store(Request $request, Photo $photo): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:50'],
            'content' => ['required', 'string', 'min:3', 'max:1000'],
        ]);

        // Sanitasi: buang semua tag HTML agar aman dari XSS.
        $name = trim(strip_tags($data['name']));
        $content = trim(strip_tags($data['content']));

        if ($name === '' || $content === '') {
            throw ValidationException::withMessages([
                'content' => 'Komentar tidak boleh kosong atau hanya berisi kode.',
            ]);
        }

        $comment = $photo->comments()->create([
            'name' => $name,
            'content' => $content,
        ]);

        return response()->json([
            'comment' => [
                'id' => $comment->id,
                'name' => $comment->name,
                'content' => $comment->content,
                'created_at' => $comment->created_at?->toIso8601String(),
            ],
            'count' => $photo->comments()->count(),
        ], 201);
    }
}
