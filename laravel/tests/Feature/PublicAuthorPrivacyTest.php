<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Series;
use App\Models\Sermon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicAuthorPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_blog_does_not_expose_author_email(): void
    {
        $author = User::factory()->create()->assignRole('editor');
        Blog::create(['title' => 'Grace', 'content' => 'x', 'status' => 'published', 'author_id' => $author->id]);

        $response = $this->getJson('/api/public/blogs/grace');

        $response->assertOk();
        $authorData = $response->json('data.author');
        $this->assertArrayNotHasKey('email', $authorData);
        $this->assertSame($author->name, $authorData['name']);
    }

    public function test_public_sermon_does_not_expose_creator_email(): void
    {
        $creator = User::factory()->create()->assignRole('editor');
        $series = Series::create(['name' => 'Romans']);
        Sermon::create(['title' => 'Grace', 'speaker' => 'P', 'sermon_date' => now(), 'status' => 'published', 'created_by' => $creator->id, 'series_id' => $series->id]);

        $response = $this->getJson('/api/public/sermons/grace');

        $response->assertOk();
        $creatorData = $response->json('data.created_by');
        $this->assertArrayNotHasKey('email', $creatorData);
        $this->assertSame($creator->name, $creatorData['name']);
    }

    public function test_sermons_table_has_no_view_count_column(): void
    {
        $this->assertFalse(Schema::hasColumn('sermons', 'view_count'));
    }
}
