<?php

namespace App\Http\Controllers;

use App\Models\Photo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhotoLikeController extends Controller
{
    /**
     * Toggle like untuk satu foto berdasarkan visitor_id per browser.
     */
    public function store(Request $request, Photo $photo): JsonResponse
    {
        $data = $request->validate([
            'visitor_id' => ['required', 'uuid'],
        ]);

        $like = $photo->likes()->where('visitor_id', $data['visitor_id'])->first();

        if ($like) {
            $like->delete();
            $liked = false;
        } else {
            try {
                $photo->likes()->create(['visitor_id' => $data['visitor_id']]);
            } catch (UniqueConstraintViolationException) {
                // Permintaan ganda (double click) — anggap sudah di-like.
            }

            $liked = true;
        }

        return response()->json([
            'liked' => $liked,
            'likes_count' => $photo->likes()->count(),
        ]);
    }
}
