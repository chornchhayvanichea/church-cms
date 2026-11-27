<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_recent_activity_mixes_content_types_newest_first(): void
    {
        $admin = User::factory()->create(['name' => 'Ada'])->assignRole('admin');

        $blog = Blog::create([
            'title' => 'Older post',
            'content' => '<p>x</p>',
            'status' => 'draft',
            'author_id' => $admin->id,
        ]);
        $blog->forceFill(['created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)])->save();

        \App\Models\Sermon::create([
            'title' => 'Newer sermon',
            'speaker' => 'P',
            'sermon_date' => now(),
            'status' => 'published',
            'created_by' => $admin->id,
        ]);

        $recent = $this->actingAs($admin)->getJson('/api/overview')->assertOk()->json('data.recent');

        $this->assertSame('sermon', $recent[0]['type']);
        $this->assertSame('Newer sermon', $recent[0]['title']);
        $this->assertSame('blog', $recent[1]['type']);
        $this->assertSame('Ada', $recent[1]['user']);
    }

    public function test_an_edited_record_reports_itself_as_updated(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $blog = Blog::create([
            'title' => 'Edited post',
            'content' => '<p>x</p>',
            'status' => 'draft',
            'author_id' => $admin->id,
        ]);
        $blog->forceFill(['created_at' => now()->subDay()])->save();

        $recent = $this->actingAs($admin)->getJson('/api/overview')->assertOk()->json('data.recent');

        $this->assertSame('updated', $recent[0]['action']);
    }

    public function test_soft_deleted_content_is_not_listed(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $blog = Blog::create([
            'title' => 'Gone',
            'content' => '<p>x</p>',
            'status' => 'draft',
            'author_id' => $admin->id,
        ]);
        $blog->delete();

        $recent = $this->actingAs($admin)->getJson('/api/overview')->assertOk()->json('data.recent');

        $this->assertNotContains('Gone', array_column($recent, 'title'));
    }
}
