<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePhotosRequest;
use App\Http\Requests\UpdatePhotoRequest;
use App\Models\Category;
use App\Models\Photo;
use App\Support\ImageOptimizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class PhotoController extends Controller
{
    public function __construct(private readonly ImageOptimizer $optimizer) {}

    /**
     * Daftar foto untuk dikelola admin.
     */
    public function index(): Response
    {
        return Inertia::render('admin/Photos', [
            'photos' => Photo::query()
                ->with('category:id,name')
                ->withCount(['likes', 'comments'])
                ->latest()
                ->get()
                ->map(fn (Photo $photo): array => [
                    'id' => $photo->id,
                    'title' => $photo->title,
                    'description' => $photo->description,
                    'thumb_url' => $photo->thumb_url,
                    'image_url' => $photo->image_url,
                    'category_id' => $photo->category_id,
                    'category_name' => $photo->category?->name,
                    'event_date' => $photo->event_date?->toDateString(),
                    'likes_count' => $photo->likes_count,
                    'comments_count' => $photo->comments_count,
                ]),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /**
     * Simpan satu atau beberapa foto sekaligus.
     */
    public function store(StorePhotosRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $files = $request->file('photos', []);
        $uploaded = 0;
        $failed = 0;

        DB::transaction(function () use ($data, $files, &$uploaded, &$failed): void {
            foreach ($files as $index => $file) {
                try {
                    $path = $this->optimizer->store($file);
                } catch (Throwable $exception) {
                    report($exception);
                    $failed++;

                    continue;
                }

                Photo::query()->create([
                    'title' => $data['titles'][$index],
                    'description' => $data['descriptions'][$index] ?? null,
                    'image_path' => $path,
                    'category_id' => $data['category_id'] ?? null,
                    'event_date' => $data['event_date'] ?? null,
                ]);

                $uploaded++;
            }
        });

        if ($uploaded === 0) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Foto gagal diunggah. Pastikan format JPG/PNG/WebP dan ukuran maksimal 5 MB.',
            ]);

            return back();
        }

        Inertia::flash('toast', [
            'type' => $failed > 0 ? 'warning' : 'success',
            'message' => $failed > 0
                ? "{$uploaded} foto berhasil diunggah, {$failed} foto gagal diproses."
                : "{$uploaded} foto berhasil diunggah.",
        ]);

        return to_route('admin.photos.index');
    }

    /**
     * Perbarui data foto (opsional ganti gambar).
     */
    public function update(UpdatePhotoRequest $request, Photo $photo): RedirectResponse
    {
        $data = $request->validated();
        $newPath = null;

        if ($request->hasFile('image')) {
            $newPath = $this->optimizer->store($request->file('image'));
        }

        $oldPath = $photo->image_path;

        $photo->update([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'event_date' => $data['event_date'] ?? null,
            ...($newPath ? ['image_path' => $newPath] : []),
        ]);

        if ($newPath) {
            $this->optimizer->delete($oldPath);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Foto berhasil diperbarui.',
        ]);

        return back();
    }

    /**
     * Hapus foto beserta file gambar dan thumbnail-nya.
     */
    public function destroy(Photo $photo): RedirectResponse
    {
        $path = $photo->image_path;

        $photo->delete();
        $this->optimizer->delete($path);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Foto berhasil dihapus.',
        ]);

        return back();
    }
}
