<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class BlogContentUrlsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create()->assignRole('admin');
    }

    private function blogWithMedia(string $content, string $file = 'pic.png'): array
    {
        $blog = Blog::create([
            'title' => 'Legacy',
            'content' => '<p>placeholder</p>',
            'status' => 'published',
            'author_id' => $this->admin->id,
            'published_at' => now(),
        ]);

        $media = $blog->addMedia(UploadedFile::fake()->image($file))->toMediaCollection('editor-images');

        $blog->update(['content' => $content]);

        return [$blog, $media];
    }

    public function test_legacy_storage_host_is_rewritten_to_the_media_url(): void
    {
        $blog = Blog::create([
            'title' => 'Legacy',
            'content' => '<p>x</p>',
            'status' => 'published',
            'author_id' => $this->admin->id,
        ]);
        $media = $blog->addMedia(UploadedFile::fake()->image('pic.png'))->toMediaCollection('editor-images');

        // a host the app no longer serves from
        $blog->update([
            'content' => '<p>see <img src="http://old-host.example/storage/'.$media->id.'/pic.png"></p>',
        ]);

        $row = collect($this->getJson('/api/public/blogs')->assertOk()->json('data'))
            ->firstWhere('id', $blog->id);

        $this->assertSame('<p>see <img src="'.$media->getUrl().'"></p>', $row['content']);
        $this->assertStringNotContainsString('old-host.example', $row['content']);
    }

    public function test_localhost_reference_still_resolves_through_the_media_record(): void
    {
        $blog = Blog::create([
            'title' => 'Legacy',
            'content' => '<p>x</p>',
            'status' => 'published',
            'author_id' => $this->admin->id,
        ]);
        $media = $blog->addMedia(UploadedFile::fake()->image('pic.png'))->toMediaCollection('editor-images');

        $blog->update([
            'content' => '<p><img src="http://localhost:8000/storage/'.$media->id.'/pic.png"></p>',
        ]);

        $row = collect($this->getJson('/api/public/blogs')->assertOk()->json('data'))
            ->firstWhere('id', $blog->id);

        // the stored string is not trusted; the URL comes from the media record
        $this->assertSame('<p><img src="'.$media->getUrl().'"></p>', $row['content']);
    }

    public function test_unknown_storage_reference_is_preserved_verbatim(): void
    {
        $blog = Blog::create([
            'title' => 'Legacy',
            'content' => '<p><img src="http://localhost:8000/storage/999999/ghost.png"></p>',
            'status' => 'published',
            'author_id' => $this->admin->id,
        ]);

        $row = collect($this->getJson('/api/public/blogs')->assertOk()->json('data'))
            ->firstWhere('id', $blog->id);

        $this->assertStringContainsString(
            'http://localhost:8000/storage/999999/ghost.png',
            $row['content'],
        );
    }

    public function test_stale_id_resolves_by_file_name_on_the_same_blog(): void
    {
        [$blog, $media] = $this->blogWithMedia(
            '<p><img src="http://localhost:8000/storage/424242/pic.png"></p>',
        );

        $row = collect($this->getJson('/api/public/blogs')->assertOk()->json('data'))
            ->firstWhere('id', $blog->id);

        $this->assertStringContainsString($media->getUrl(), $row['content']);
    }

    public function test_external_images_and_plain_text_are_untouched(): void
    {
        $blog = Blog::create([
            'title' => 'Legacy',
            'content' => '<p>Hello <img src="https://cdn.example.com/a.png"> world</p>',
            'status' => 'published',
            'author_id' => $this->admin->id,
        ]);

        $row = collect($this->getJson('/api/public/blogs')->assertOk()->json('data'))
            ->firstWhere('id', $blog->id);

        $this->assertSame('<p>Hello <img src="https://cdn.example.com/a.png"> world</p>', $row['content']);
    }
}
