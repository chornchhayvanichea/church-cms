<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_remove_avatar_clears_it_but_keeps_the_image_in_the_library(): void
    {
        $user = User::factory()->create()->assignRole('admin');
        $media = $user->addMedia(UploadedFile::fake()->image('old.jpg'))->toMediaCollection('User/avatar');
        $this->assertCount(1, $user->getMedia('User/avatar'));

        $response = $this->actingAs($user)->postJson('/api/profile', ['remove_avatar' => '1']);

        $response->assertOk();
        $this->assertNull($response->json('data.avatar'));
        $this->assertCount(0, $user->fresh()->getMedia('User/avatar'));
        $this->assertDatabaseHas('media', ['id' => $media->id, 'collection_name' => 'Media/image']);
    }

    public function test_avatar_url_from_media_library_is_persisted(): void
    {
        $user = User::factory()->create()->assignRole('admin');
        $url = 'https://example.com/storage/12/pic.png';

        $response = $this->actingAs($user)->postJson('/api/profile', ['avatar_url' => $url]);

        $response->assertOk();
        $this->assertSame($url, $response->json('data.avatar'));
        $this->assertSame($url, $user->fresh()->avatar);
    }

    public function test_avatar_url_must_be_a_url(): void
    {
        $user = User::factory()->create()->assignRole('admin');

        $this->actingAs($user)
            ->postJson('/api/profile', ['avatar_url' => 'not-a-url'])
            ->assertStatus(422);
    }

    public function test_uploading_a_file_still_works(): void
    {
        $user = User::factory()->create()->assignRole('admin');

        $response = $this->actingAs($user)->postJson('/api/profile', [
            'avatar' => UploadedFile::fake()->image('new.jpg'),
        ]);

        $response->assertOk();
        $this->assertNotEmpty($response->json('data.avatar'));
        $this->assertCount(1, $user->fresh()->getMedia('User/avatar'));
    }

    public function test_resubmitting_the_current_media_url_keeps_the_uploaded_file(): void
    {
        $user = User::factory()->create()->assignRole('admin');
        $user->addMedia(UploadedFile::fake()->image('keep.jpg'))->toMediaCollection('User/avatar');
        $url = $user->getFirstMediaUrl('User/avatar');

        $this->actingAs($user)->postJson('/api/profile', ['avatar_url' => $url])->assertOk();

        $this->assertCount(1, $user->fresh()->getMedia('User/avatar'));
    }

    public function test_switching_to_a_library_url_keeps_the_old_image_in_the_library(): void
    {
        $user = User::factory()->create()->assignRole('admin');
        $media = $user->addMedia(UploadedFile::fake()->image('old.jpg'))->toMediaCollection('User/avatar');
        $url = 'https://example.com/storage/99/pic.png';

        $this->actingAs($user)->postJson('/api/profile', ['avatar_url' => $url])->assertOk();

        $this->assertCount(0, $user->fresh()->getMedia('User/avatar'));
        $this->assertSame($url, $user->fresh()->avatar);
        $this->assertDatabaseHas('media', ['id' => $media->id, 'collection_name' => 'Media/image']);
    }

    public function test_removing_a_library_avatar_does_not_delete_the_library_image(): void
    {
        $user = User::factory()->create()->assignRole('admin');
        $media = $user->addMedia(UploadedFile::fake()->image('lib.jpg'))->toMediaCollection('Media/image');
        $user->update(['avatar' => $media->getUrl()]);

        $this->actingAs($user)->postJson('/api/profile', ['remove_avatar' => '1'])->assertOk();

        $this->assertNull($user->fresh()->avatar);
        $this->assertDatabaseHas('media', ['id' => $media->id, 'collection_name' => 'Media/image']);
    }
}
