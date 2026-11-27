<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BlogEditorImagesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create()->assignRole('admin');
    }

    private function uploadEditorImage(): string
    {
        return $this->actingAs($this->admin)
            ->postJson('/api/blogs/upload-editor-image', ['image' => UploadedFile::fake()->image('pic.png')])
            ->assertOk()
            ->json('url');
    }

    public function test_editor_upload_returns_an_absolute_url(): void
    {
        $url = $this->uploadEditorImage();

        $this->assertStringStartsWith('http', $url);
        $this->assertStringContainsString('/storage/', $url);
    }

    public function test_storing_a_blog_moves_temp_images_into_the_blog_and_rewrites_content(): void
    {
        $url = $this->uploadEditorImage();
        $tempId = (int) filter_var($url, FILTER_SANITIZE_NUMBER_INT);

        $response = $this->actingAs($this->admin)->postJson('/api/blogs', [
            'title' => 'Hello',
            'content' => "<p>see <img src=\"{$url}\"></p>",
        ]);
        $response->assertCreated();

        $blogMedia = $response->json('data.id');
        $blog = \App\Models\Blog::find($blogMedia);
        $copies = $blog->getMedia('editor-images');

        $this->assertCount(1, $copies);
        $this->assertStringContainsString($copies->first()->getUrl(), $blog->content);
        $this->assertStringNotContainsString("/storage/{$tempId}/", $blog->content);
        $this->assertCount(0, $this->admin->fresh()->getMedia('editor-temp'));
    }

    public function test_updating_a_blog_adds_new_editor_images_and_drops_unreferenced_ones(): void
    {
        $url = $this->uploadEditorImage();
        $response = $this->actingAs($this->admin)->postJson('/api/blogs', [
            'title' => 'Hello',
            'content' => "<p>see <img src=\"{$url}\"></p>",
        ]);
        $response->assertCreated();
        $id = $response->json('data.id');
        $oldCopyUrl = \App\Models\Blog::find($id)->getMedia('editor-images')->first()->getUrl();

        // editing adds a new image and keeps the old one
        $url2 = $this->uploadEditorImage();
        $response = $this->actingAs($this->admin)->putJson("/api/blogs/{$id}", [
            'content' => "<p><img src=\"{$oldCopyUrl}\"><img src=\"{$url2}\"></p>",
        ]);
        $response->assertOk();
        $blog = \App\Models\Blog::find($id);
        $this->assertCount(2, $blog->getMedia('editor-images'));

        // then removes both references, so both copies go away
        $response = $this->actingAs($this->admin)->putJson("/api/blogs/{$id}", [
            'content' => '<p>no images now</p>',
        ]);
        $response->assertOk();
        $this->assertCount(0, \App\Models\Blog::find($id)->getMedia('editor-images'));
        $this->assertCount(0, $this->admin->fresh()->getMedia('editor-temp'));
    }

    public function test_editing_after_domain_change_keeps_editor_images(): void
    {
        $url = $this->uploadEditorImage();
        $response = $this->actingAs($this->admin)->postJson('/api/blogs', [
            'title' => 'Hello',
            'content' => "<p>see <img src=\"{$url}\"></p>",
        ]);
        $response->assertCreated();
        $id = $response->json('data.id');

        // content written under the old host survives a domain change
        $blog = \App\Models\Blog::find($id);
        $blog->update(['content' => str_replace(config('app.url'), 'https://old-host.example', $blog->content)]);

        $response = $this->actingAs($this->admin)->putJson("/api/blogs/{$id}", ['title' => 'Renamed']);
        $response->assertOk();

        $this->assertCount(1, \App\Models\Blog::find($id)->getMedia('editor-images'));
    }

    public function test_thumbnail_picked_from_a_temp_image_is_rewritten_to_the_copy(): void
    {
        $url = $this->uploadEditorImage();
        $tempId = (int) filter_var($url, FILTER_SANITIZE_NUMBER_INT);

        $response = $this->actingAs($this->admin)->postJson('/api/blogs', [
            'title' => 'Hello',
            'content' => '<p>no image in content</p>',
            'thumbnail_url' => $url,
        ]);
        $response->assertCreated();

        $blog = \App\Models\Blog::find($response->json('data.id'));

        $this->assertSame($blog->getMedia('editor-images')->first()->getUrl(), $blog->thumbnail);
        $this->assertStringNotContainsString("/storage/{$tempId}/", (string) $blog->thumbnail);
        $this->assertCount(0, $this->admin->fresh()->getMedia('editor-temp'));
    }

    public function test_stale_thumbnail_host_and_id_resolve_to_the_blog_copy(): void
    {
        $url = $this->uploadEditorImage();
        $response = $this->actingAs($this->admin)->postJson('/api/blogs', [
            'title' => 'Hello',
            'content' => "<p>see <img src=\"{$url}\"></p>",
            'thumbnail_url' => $url,
            'status' => 'published',
            'published_at' => now()->toISOString(),
        ]);
        $response->assertCreated();

        $blog = \App\Models\Blog::find($response->json('data.id'));
        $copy = $blog->getMedia('editor-images')->first();

        // simulate legacy data pointing at a deleted temp id on an old host
        $blog->update(['thumbnail' => 'http://old-host.example/storage/999999/'.$copy->file_name]);

        $row = collect($this->getJson('/api/public/blogs')->assertOk()->json('data'))
            ->firstWhere('id', $blog->id);

        $this->assertSame($copy->getUrl(), $row['thumbnail']);
    }

    public function test_thumbnail_resolves_for_multiple_blogs(): void
    {
        $expected = [];

        foreach ([1, 2] as $i) {
            $url = $this->uploadEditorImage();
            $response = $this->actingAs($this->admin)->postJson('/api/blogs', [
                'title' => "Blog {$i}",
                'content' => '<p>body</p>',
                'thumbnail_url' => $url,
                'status' => 'published',
                'published_at' => now()->toISOString(),
            ]);
            $response->assertCreated();

            $blog = \App\Models\Blog::find($response->json('data.id'));
            $expected[$blog->id] = $blog->getMedia('editor-images')->first()->getUrl();
        }

        $rows = collect($this->getJson('/api/public/blogs')->assertOk()->json('data'))->keyBy('id');

        foreach ($expected as $id => $url) {
            $this->assertSame($url, $rows[$id]['thumbnail']);
        }
    }
}
