<?php

use App\Models\Category;
use App\Models\Comment;
use App\Models\Photo;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

function makePhoto(array $attributes = []): Photo
{
    $category = Category::query()->create([
        'name' => 'Upacara',
        'slug' => 'upacara',
    ]);

    return Photo::query()->create([
        'title' => 'Upacara Bendera',
        'description' => 'Kegiatan upacara mingguan.',
        'image_path' => 'photos/contoh.webp',
        'category_id' => $category->id,
        'event_date' => '2026-11-02',
        ...$attributes,
    ]);
}

test('pengunjung dapat membuka galeri', function () {
    makePhoto();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Gallery')
            ->has('photos', 1)
            ->has('categories', 1)
        );
});

test('like hanya tercatat satu kali per visitor dan bisa dibatalkan', function () {
    $photo = makePhoto();
    $visitor = (string) Str::uuid();

    $this->postJson(route('photos.like', $photo), ['visitor_id' => $visitor])
        ->assertOk()
        ->assertJson(['liked' => true, 'likes_count' => 1]);

    $this->postJson(route('photos.like', $photo), ['visitor_id' => $visitor])
        ->assertOk()
        ->assertJson(['liked' => false, 'likes_count' => 0]);

    expect($photo->likes()->count())->toBe(0);
});

test('komentar disanitasi dan ditampilkan terbaru lebih dulu', function () {
    $photo = makePhoto();

    $this->postJson(route('photos.comments.store', $photo), [
        'name' => 'Budi',
        'content' => 'Keren sekali <script>alert("xss")</script>',
    ])->assertCreated();

    $comment = Comment::query()->firstOrFail();

    expect($comment->content)->toBe('Keren sekali alert("xss")');
    expect($comment->name)->toBe('Budi');

    $this->getJson(route('photos.comments.index', $photo))
        ->assertOk()
        ->assertJsonPath('count', 1)
        ->assertJsonPath('comments.0.name', 'Budi');
});

test('komentar dibatasi lima per menit per pengunjung', function () {
    $photo = makePhoto();

    foreach (range(1, 5) as $index) {
        $this->postJson(route('photos.comments.store', $photo), [
            'name' => 'Pengunjung',
            'content' => "Komentar nomor {$index}",
        ])->assertCreated();
    }

    $this->postJson(route('photos.comments.store', $photo), [
        'name' => 'Pengunjung',
        'content' => 'Komentar keenam',
    ])->assertTooManyRequests();
});

test('admin dapat membuka semua halaman pengelolaan', function () {
    $admin = User::factory()->admin()->create();

    foreach (['admin.photos.index', 'admin.categories.index', 'admin.comments.index'] as $routeName) {
        $this->actingAs($admin)->get(route($routeName))->assertOk();
    }
});

test('pengguna biasa tidak bisa mengunggah foto', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.photos.store'), [
            'photos' => [UploadedFile::fake()->image('upacara.jpg')],
            'titles' => ['Upacara'],
        ])
        ->assertForbidden();
});

test('admin dapat mengunggah foto dan gambar dikompres ke webp', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();
    $category = Category::query()->create([
        'name' => 'Olahraga',
        'slug' => 'olahraga',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.photos.store'), [
            'photos' => [UploadedFile::fake()->image('futsal.jpg', 2400, 1600)],
            'titles' => ['Final Futsal'],
            'descriptions' => ['Pertandingan seru.'],
            'category_id' => $category->id,
            'event_date' => '2026-10-17',
        ])
        ->assertRedirect(route('admin.photos.index'));

    $photo = Photo::query()->firstOrFail();

    expect($photo->title)->toBe('Final Futsal');
    expect($photo->image_path)->toEndWith('.webp');

    Storage::disk('public')->assertExists($photo->image_path);
    Storage::disk('public')->assertExists(
        dirname($photo->image_path).'/thumbs/'.basename($photo->image_path),
    );
});
