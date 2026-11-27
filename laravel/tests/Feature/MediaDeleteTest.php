<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaDeleteTest extends TestCase
{
    use RefreshDatabase;

    private function libraryImage(): array
    {
        $user = User::factory()->create()->assignRole('dev');
        $media = $user->addMedia(UploadedFile::fake()->image('pic.jpg'))->toMediaCollection('Media/image');

        return [$user, $media];
    }

    public function test_a_dev_can_delete_unused_library_media(): void
    {
        [$dev, $media] = $this->libraryImage();

        $this->actingAs($dev)
            ->deleteJson("/api/media/{$media->id}")
            ->assertOk();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
        Storage::disk('public')->assertMissing($media->getPathRelativeToRoot());
    }

    public function test_an_admin_can_still_delete_unused_library_media(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $media = $admin->addMedia(UploadedFile::fake()->image('pic.jpg'))->toMediaCollection('Media/image');

        $this->actingAs($admin)
            ->deleteJson("/api/media/{$media->id}")
            ->assertOk();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_an_editor_cannot_delete_media(): void
    {
        [, $media] = $this->libraryImage();
        $editor = User::factory()->create()->assignRole('editor');

        $this->actingAs($editor)
            ->deleteJson("/api/media/{$media->id}")
            ->assertForbidden();
    }

    public function test_media_attached_to_content_is_not_reachable_from_the_library(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $sermon = \App\Models\Sermon::create(['title' => 'Grace', 'speaker' => 'P', 'sermon_date' => now(), 'status' => 'published', 'created_by' => $admin->id]);
        $sermon->addMedia(UploadedFile::fake()->image('thumb.jpg'))->toMediaCollection('Sermon/thumbnail');

        $mediaId = $sermon->getMedia('Sermon/thumbnail')->first()->id;

        $this->actingAs($admin)
            ->deleteJson("/api/media/{$mediaId}")
            ->assertNotFound();

        $this->assertDatabaseHas('media', ['id' => $mediaId]);
    }

    public function test_cannot_delete_media_used_as_a_blog_thumbnail(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $media = $admin->addMedia(UploadedFile::fake()->image('t.jpg'))->toMediaCollection('Media/image');

        Blog::create([
            'title' => 'Uses thumb',
            'content' => '<p>x</p>',
            'status' => 'draft',
            'author_id' => $admin->id,
            'thumbnail' => $media->getUrl(),
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/media/{$media->id}")
            ->assertStatus(422)
            ->assertJsonPath('in_use', true);
    }

    public function test_cannot_delete_media_used_as_an_avatar(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $media = $admin->addMedia(UploadedFile::fake()->image('a.jpg'))->toMediaCollection('Media/image');

        User::where('id', $admin->id)->update(['avatar' => $media->getUrl()]);

        $this->actingAs($admin)
            ->deleteJson("/api/media/{$media->id}")
            ->assertStatus(422)
            ->assertJsonPath('in_use', true);
    }

    public function test_force_deletes_own_media_that_is_in_use(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $media = $admin->addMedia(UploadedFile::fake()->image('t2.jpg'))->toMediaCollection('Media/image');

        Blog::create([
            'title' => 'Uses thumb',
            'content' => '<p>x</p>',
            'status' => 'draft',
            'author_id' => $admin->id,
            'thumbnail' => $media->getUrl(),
        ]);

        $this->actingAs($admin)
            ->deleteJson("/api/media/{$media->id}?force=true")
            ->assertOk();

        $this->assertDatabaseMissing('media', ['id' => $media->id]);
    }

    public function test_another_users_media_cannot_be_deleted(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $other = User::factory()->create()->assignRole('editor');
        $media = $other->addMedia(UploadedFile::fake()->image('free.jpg'))->toMediaCollection('Media/image');

        $this->actingAs($admin)
            ->deleteJson("/api/media/{$media->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('media', ['id' => $media->id]);
    }
}
