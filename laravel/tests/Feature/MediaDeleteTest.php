<?php

namespace Tests\Feature;

use App\Models\Series;
use App\Models\Sermon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MediaDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_delete_media_used_by_a_sermon(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $sermon = Sermon::create(['title' => 'Grace', 'speaker' => 'P', 'sermon_date' => now(), 'status' => 'published', 'created_by' => $admin->id]);
        $sermon->addMedia(UploadedFile::fake()->image('thumb.jpg'))->toMediaCollection('Sermon/thumbnail');

        $mediaId = $sermon->getMedia('Sermon/thumbnail')->first()->id;

        $this->actingAs($admin)
            ->deleteJson("/api/media/{$mediaId}")
            ->assertStatus(422)
            ->assertJsonPath('in_use', true);
    }

    public function test_cannot_delete_media_used_by_a_series(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $series = Series::create(['name' => 'Romans']);
        $series->addMedia(UploadedFile::fake()->image('cover.jpg'))->toMediaCollection('Series/thumbnails');
        $mediaId = $series->getMedia('Series/thumbnails')->first()->id;

        $this->actingAs($admin)
            ->deleteJson("/api/media/{$mediaId}")
            ->assertStatus(422);
    }

    public function test_unused_user_media_deletes_without_confirmation(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $media = $admin->addMedia(UploadedFile::fake()->image('scratch.jpg'))->toMediaCollection('editor-temp');

        $this->actingAs($admin)
            ->deleteJson("/api/media/{$media->id}")
            ->assertOk();
    }
}
