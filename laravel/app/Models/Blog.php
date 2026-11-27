<?php

namespace App\Models;

use App\Traits\HasMediaUpload as TraitsHasMediaUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Blog extends Model implements HasMedia
{
    use HasSlug, InteractsWithMedia, SoftDeletes, TraitsHasMediaUpload;

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('preview')->fit(Fit::Contain, 300, 300)->nonQueued();
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()->generateSlugsFrom('title')->saveSlugsTo('slug');
    }

    public function thumbnailUrl(): ?string
    {
        $media = $this->getFirstMedia('Blog/thumbnail');

        if (! $media && $this->thumbnail) {
            $path = parse_url($this->thumbnail, PHP_URL_PATH) ?: $this->thumbnail;

            // external image: nothing to resolve
            if (! preg_match('#/storage/(\d+)/([^/]+)$#', $path, $m)) {
                return $this->thumbnail;
            }

            // stale id (e.g. a temp editor image) → fall back to the same file on this blog
            $media = Media::find((int) $m[1]) ?: $this->media->firstWhere('file_name', $m[2]);
        }

        return $media?->getUrl();
    }

    /**
     * Rewrite legacy /storage/{id}/{file} references to the current URL of the
     * matching media record. Unknown references are left untouched.
     */
    public function rewrittenContent(): ?string
    {
        $content = $this->content;

        if (! $content || ! str_contains($content, '/storage/')) {
            return $content;
        }

        return preg_replace_callback(
            '#https?://[^"\'\s<>]*?/storage/(\d+)/([^"\'\s<>/?]+)#',
            function (array $m) {
                $media = Media::find((int) $m[1]) ?: $this->media->firstWhere('file_name', $m[2]);

                return $media?->getUrl() ?? $m[0];
            },
            $content,
        );
    }

    protected $fillable = [
        'title', 'slug', 'content', 'excerpt', 'thumbnail', 'status', 'author_id', 'published_at',
    ];

    public function author()
    {
        return $this->belongsTo(User::class);
    }
}
