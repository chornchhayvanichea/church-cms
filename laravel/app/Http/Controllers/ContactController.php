<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\ContactSubmission;
use App\Models\Event;
use App\Models\Sermon;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContactController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string', 'max:5000'],
        ]);

        ContactSubmission::create($data);

        return response()->json(['message' => 'Message sent successfully.']);
    }

    public function overview(): JsonResponse
    {
        // derived from the records themselves: no activity table to keep in sync
        $recent = Blog::with('author')->latest('updated_at')->take(10)->get()
            ->map(fn (Blog $blog) => $this->activity('blog', $blog, $blog->title, $blog->author?->name))
            ->concat(
                Sermon::with('creator')->latest('updated_at')->take(10)->get()
                    ->map(fn (Sermon $sermon) => $this->activity('sermon', $sermon, $sermon->title, $sermon->creator?->name))
            )
            ->concat(
                Event::with('creator')->latest('updated_at')->take(10)->get()
                    ->map(fn (Event $event) => $this->activity('event', $event, $event->title, $event->creator?->name))
            )
            ->sortByDesc('at')
            ->take(8)
            ->values();

        return response()->json([
            'data' => [
                'blogs' => Blog::count(),
                'sermons' => Sermon::count(),
                'events' => Event::count(),
                'users' => User::count(),
                'recent' => $recent,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function activity(string $type, Blog|Sermon|Event $model, string $title, ?string $user): array
    {
        return [
            'type' => $type,
            'id' => $model->id,
            'title' => $title,
            'user' => $user,
            'action' => $model->updated_at->gt($model->created_at) ? 'updated' : 'created',
            'at' => $model->updated_at,
        ];
    }
}
