<?php

namespace App\Http\Controllers;

use App\Http\Requests\MediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Blog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class MediaController extends Controller
{
    private const MEDIA_COLLECTIONS = [
        'image' => 'Media/image',
        'audio' => 'Media/audio',
        'video' => 'Media/video',
    ];

    public function index(Request $request): AnonymousResourceCollection
    {
        $media = QueryBuilder::for(Media::class)
            // the library is per-user: uploads belong to the user, never shared
            ->where('model_type', $request->user()->getMorphClass())
            ->where('model_id', $request->user()->id)
            ->allowedFilters([
                AllowedFilter::partial('mime_type'),
            ])
            ->paginate(30);

        return MediaResource::collection($media);
    }

    public function store(MediaRequest $request): MediaResource
    {
        $user = auth()->user();
        $file = $request->file('file');
        $collection = self::MEDIA_COLLECTIONS[$request->collection];
        $extension = $file->getClientOriginalExtension();
        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $uniqueName = $this->uniqueMediaName($baseName, $collection);

        $media = $user->addMediaFromRequest('file')
            ->usingName($uniqueName)
            ->usingFileName("{$uniqueName}.{$extension}")
            ->toMediaCollection($collection);

        return new MediaResource($media);
    }

    private function uniqueMediaName(string $baseName, string $collection): string
    {
        $name = $baseName;
        $counter = 1;

        while (Media::where('collection_name', $collection)->where('name', $name)->exists()) {
            $name = "{$baseName} ({$counter})";
            $counter++;
        }

        return $name;
    }

    public function destroy(int $id, Request $request): JsonResponse
    {
        abort_unless($request->user()->hasAnyRole(['admin', 'dev']), 403, 'Unauthorized.');

        $media = Media::findOrFail($id);

        // own uploads only; 404 so other users' media ids stay unguessable
        abort_unless(
            $media->model_type === $request->user()->getMorphClass()
                && $media->model_id === $request->user()->id,
            404,
        );

        if (! $request->boolean('force')) {
            // original_url is an accessor, not a column: compare against a real column instead
            $url = $media->getUrl();

            $inUse = $media->collection_name === 'User/avatar'
                || Blog::where('thumbnail', $url)->exists()
                || User::where('avatar', $url)->exists();

            if ($inUse) {
                return response()->json([
                    'message' => 'Media is in use. Are you sure you want to delete it?',
                    'in_use' => true,
                ], 422);
            }
        }

        $media->delete();

        return response()->json([
            'message' => 'Media deleted successfully.',
        ]);
    }
}
