<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MediaVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_library_only_lists_your_own_uploads(): void
    {
        $mine = User::factory()->create()->assignRole('editor');
        $theirs = User::factory()->create()->assignRole('editor');

        $ownMedia = $mine->addMedia(UploadedFile::fake()->image('mine.jpg'))->toMediaCollection('Media/image');
        $otherMedia = $theirs->addMedia(UploadedFile::fake()->image('theirs.jpg'))->toMediaCollection('Media/image');

        $ids = collect(
            $this->actingAs($mine)
                ->getJson('/api/media')
                ->assertOk()
                ->json('data')
        )->pluck('id')->all();

        $this->assertContains($ownMedia->id, $ids);
        $this->assertNotContains($otherMedia->id, $ids);
    }

    public function test_the_library_never_leaks_content_media(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $sermon = \App\Models\Sermon::create(['title' => 'Grace', 'speaker' => 'P', 'sermon_date' => now(), 'status' => 'published', 'created_by' => $admin->id]);
        $sermonMedia = $sermon->addMedia(UploadedFile::fake()->image('thumb.jpg'))->toMediaCollection('Sermon/thumbnail');

        $ids = collect(
            $this->actingAs($admin)->getJson('/api/media')->assertOk()->json('data')
        )->pluck('id')->all();

        $this->assertNotContains($sermonMedia->id, $ids);
    }
}
