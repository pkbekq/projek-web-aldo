<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string $image_path
 * @property int|null $category_id
 * @property Carbon|null $event_date
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $likes_count
 * @property-read int|null $comments_count
 * @property-read Category|null $category
 */
class Photo extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'image_path',
        'category_id',
        'event_date',
    ];

    /**
     * @var list<string>
     */
    protected $appends = ['image_url', 'thumb_url'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'date',
        ];
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<Like, $this>
     */
    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * URL gambar ukuran penuh.
     *
     * @return Attribute<string, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(
            fn (): string => Storage::disk('public')->url($this->image_path),
        );
    }

    /**
     * URL gambar kecil untuk grid galeri.
     *
     * @return Attribute<string, never>
     */
    protected function thumbUrl(): Attribute
    {
        return Attribute::get(function (): string {
            $directory = dirname($this->image_path);
            $fileName = basename($this->image_path);
            $thumbPath = ($directory === '.' ? '' : $directory.'/').'thumbs/'.$fileName;

            return Storage::disk('public')->url($thumbPath);
        });
    }
}
