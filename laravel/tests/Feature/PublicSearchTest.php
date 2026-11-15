<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\Event;
use App\Models\Series;
use App\Models\Sermon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_excludes_past_events(): void
    {
        $user = User::factory()->create();
        Event::create(['title' => 'Harvest Concert', 'event_date' => now()->addWeek(), 'status' => 'upcoming', 'created_by' => $user->id]);
        Event::create(['title' => 'Old Conference', 'event_date' => now()->subMonth(), 'status' => 'past', 'created_by' => $user->id]);

        $response = $this->getJson('/api/public/search?q=conference');

        $response->assertOk();
        $this->assertSame([], $response->json('events'));
    }

    public function test_search_treats_percent_as_literal(): void
    {
        $user = User::factory()->create();
        Sermon::create(['title' => 'Grace Abounds', 'speaker' => 'P', 'sermon_date' => now(), 'status' => 'published', 'created_by' => $user->id]);
        Blog::create(['title' => 'Grace Notes', 'content' => 'x', 'status' => 'published', 'author_id' => $user->id]);

        $response = $this->getJson('/api/public/search?q=%25%25');

        $response->assertOk();
        $this->assertSame([], $response->json('sermons'));
        $this->assertSame([], $response->json('blogs'));
    }

    public function test_search_finds_published_content(): void
    {
        $author = User::factory()->create();
        Sermon::create(['title' => 'Grace Abounds', 'speaker' => 'P', 'sermon_date' => now(), 'status' => 'published', 'created_by' => $author->id]);
        Blog::create(['title' => 'Grace Notes', 'content' => 'x', 'status' => 'published', 'author_id' => $author->id]);
        Sermon::create(['title' => 'Hidden Draft', 'speaker' => 'P', 'sermon_date' => now(), 'status' => 'draft', 'created_by' => $author->id]);

        $response = $this->getJson('/api/public/search?q=grace');

        $response->assertOk();
        $this->assertCount(1, $response->json('sermons'));
        $this->assertCount(1, $response->json('blogs'));
    }
}
