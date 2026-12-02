<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    /**
     * Daftar kategori/album.
     */
    public function index(): Response
    {
        return Inertia::render('admin/Categories', [
            'categories' => Category::query()
                ->withCount('photos')
                ->orderBy('name')
                ->get(['id', 'name', 'slug']),
        ]);
    }

    /**
     * Tambah kategori baru.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge(['name' => $this->cleanName($request)]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:40', 'unique:categories,name'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah ada.',
            'name.max' => 'Nama kategori maksimal 40 karakter.',
        ]);

        Category::query()->create([
            'name' => $data['name'],
            'slug' => Category::makeUniqueSlug($data['name']),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kategori berhasil ditambahkan.',
        ]);

        return back();
    }

    /**
     * Ubah nama kategori.
     */
    public function update(Request $request, Category $category): RedirectResponse
    {
        $request->merge(['name' => $this->cleanName($request)]);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'min:2',
                'max:40',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah ada.',
            'name.max' => 'Nama kategori maksimal 40 karakter.',
        ]);

        $category->update([
            'name' => $data['name'],
            'slug' => Category::makeUniqueSlug($data['name'], $category->id),
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kategori berhasil diperbarui.',
        ]);

        return back();
    }

    /**
     * Hapus kategori. Foto di dalamnya tetap ada tanpa kategori.
     */
    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Kategori dihapus. Foto di dalamnya tetap tersimpan tanpa kategori.',
        ]);

        return back();
    }

    private function cleanName(Request $request): string
    {
        return trim(strip_tags((string) $request->input('name')));
    }
}
