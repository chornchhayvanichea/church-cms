<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class BlogThumbnailValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create()->assignRole('admin');
    }

    private function store(array $payload)
    {
        return $this->actingAs($this->admin)->postJson('/api/blogs', [
            'title' => 'Post',
            'content' => '<p>x</p>',
            ...$payload,
        ]);
    }

    public function test_a_valid_image_thumbnail_is_accepted(): void
    {
        $this->store(['thumbnail' => UploadedFile::fake()->image('thumb.jpg')])
            ->assertCreated();
    }

    public function test_a_non_image_thumbnail_is_rejected(): void
    {
        $this->store(['thumbnail' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertStatus(422)
            ->assertJsonValidationErrors('thumbnail');
    }

    public function test_an_svg_thumbnail_is_rejected(): void
    {
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $this->store(['thumbnail' => $svg])
            ->assertStatus(422)
            ->assertJsonValidationErrors('thumbnail');
    }

    public function test_an_oversized_thumbnail_is_rejected(): void
    {
        $this->store(['thumbnail' => UploadedFile::fake()->image('big.jpg')->size(3000)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('thumbnail');
    }

    public function test_a_blog_can_still_be_saved_without_a_thumbnail(): void
    {
        $this->store([])->assertCreated();
    }
}
