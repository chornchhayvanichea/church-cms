<?php

namespace App\Http\Controllers;

use App\Http\Requests\Blog\BlogStoreRequest;
use App\Http\Requests\Blog\BlogUpdateRequest;
use App\Http\Resources\BlogResource;
use App\Models\Blog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Auth;
use Mews\Purifier\Facades\Purifier;
use Spatie\MediaLibrary\MediaCollections\Models\Media as SpatieMedia;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class BlogController extends Controller
{
    private const BLOG_THUMBNAIL = 'Blog/thumbnail';

    public function publicIndex(): AnonymousResourceCollection
    {
        $blogs = QueryBuilder::for(Blog::class)
            ->with('author')
            ->where('status', 'published')
            ->allowedFilters([AllowedFilter::partial('title')])
            ->defaultSort('-published_at')
            ->paginate(12);

        return BlogResource::collection($blogs);
    }

    public function publicShow(Blog $blog): BlogResource
    {
        abort_if($blog->status !== 'published', 404);
        $blog->load('author');

        return new BlogResource($blog);
    }

    public function show(Blog $blog): BlogResource
    {
        $blog->load('author');

        return new BlogResource($blog);
    }

    public function index(): AnonymousResourceCollection
    {
        $blogs = QueryBuilder::for(Blog::class)
            ->with('author')
            ->allowedFilters([
                AllowedFilter::partial('title'),
                AllowedFilter::exact('status'),
                AllowedFilter::exact('author_id'),
            ])
            ->defaultSort('-created_at')
            ->allowedSorts(['created_at', 'title', 'published_at'])
            ->paginate(15);

        return BlogResource::collection($blogs);
    }

    public function store(BlogStoreRequest $request): BlogResource
    {
        $validated = $request->validated();

        if (isset($validated['content'])) {
            $validated['content'] = Purifier::clean($validated['content']);
        }

        $blog = Blog::create([
            ...$validated,
            'author_id' => Auth::id(),
        ]);

        $blog->handleMediaUpload($request, 'thumbnail', self::BLOG_THUMBNAIL);

        $content = $validated['content'] ?? $blog->content;
        $this->syncEditorImages($blog, $content);
        $blog->update(['content' => $content]);

        $blog->load('author');

        return new BlogResource($blog);
    }

    public function uploadEditorImage(Request $request): JsonResponse
    {
        $request->validate(['image' => 'required|image|max:2048']);
        $media = auth()->user()->addMediaFromRequest('image')->toMediaCollection('editor-temp');

        return response()->json([
            'url' => $media->getUrl(),
            'media_id' => $media->id,
        ]);
    }

    public function update(BlogUpdateRequest $request, Blog $blog): BlogResource
    {
        $validated = $request->validated();

        if (isset($validated['content'])) {
            $validated['content'] = Purifier::clean($validated['content']);
        }

        if ($request->hasFile('thumbnail')) {
            $blog->clearMediaCollection(self::BLOG_THUMBNAIL);
        } elseif ($request->boolean('remove_thumbnail')) {
            $blog->clearMediaCollection(self::BLOG_THUMBNAIL);
            $blog->thumbnail = null;
            $blog->save();
        }
        $blog->handleMediaUpload($request, 'thumbnail', self::BLOG_THUMBNAIL);

        $blog->update($validated);
        $content = $blog->content;
        $this->syncEditorImages($blog, $content);
        if ($content !== $blog->content) {
            $blog->update(['content' => $content]);
        }

        $oldMedia = $blog->getMedia('editor-images');
        foreach ($oldMedia as $media) {
            // match by media id path too: full URLs embed the app host, which changes on domain moves
            if (! str_contains($blog->content, $media->getUrl())
                && ! str_contains($blog->content, '/storage/'.$media->id.'/')) {
                $media->delete();
            }
        }

        $blog->load('author');

        return new BlogResource($blog);
    }

    public function destroy(Blog $blog): JsonResponse
    {
        $blog->clearMediaCollection(self::BLOG_THUMBNAIL);
        $blog->clearMediaCollection('editor-images');
        $blog->delete();

        return response()->json([
            'message' => 'Blog has been deleted successfully.',
        ]);
    }

    /**
     * Copy the user's scratch editor uploads onto the blog, point the content
     * HTML at the copies, and empty the scratchpad.
     * shortcut: all temp images go to one blog per save, concurrent drafts on
     * two blogs would lose images — upgrade if that becomes a workflow.
     */
    private function syncEditorImages(Blog $blog, string &$content): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        // re-query, don't trust the morph relation cache (stale within a request cycle)
        $rows = SpatieMedia::query()
            ->where('model_type', User::class)
            ->where('model_id', $user->id)
            ->where('collection_name', 'editor-temp')
            ->get();
        $rows->each(function ($media) use ($blog, &$content) {
            $copy = $media->copy($blog, 'editor-images');
            $from = [$media->getUrl(), '/storage/'.$media->id.'/'.$media->file_name];
            $content = str_replace($from, $copy->getUrl(), $content);

            if ($blog->thumbnail) {
                $thumbnail = str_replace($from, $copy->getUrl(), $blog->thumbnail);
                if ($thumbnail !== $blog->thumbnail) {
                    $blog->thumbnail = $thumbnail;
                    $blog->save();
                }
            }

            $media->delete();
        });
    }
}
