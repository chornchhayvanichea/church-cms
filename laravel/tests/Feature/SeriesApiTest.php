<?php

namespace Tests\Feature;

use App\Models\Series;
use App\Models\Sermon;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeriesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_sermons_replaces_series_membership(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $series = Series::create(['name' => 'Romans']);
        $other = Series::create(['name' => 'Psalms']);

        $a = Sermon::create(['title' => 'A', 'speaker' => 'P', 'sermon_date' => now(), 'series_id' => $other->id, 'created_by' => $admin->id]);
        $b = Sermon::create(['title' => 'B', 'speaker' => 'P', 'sermon_date' => now(), 'series_id' => $series->id, 'created_by' => $admin->id]);
        Sermon::create(['title' => 'C', 'speaker' => 'P', 'sermon_date' => now(), 'created_by' => $admin->id]);

        $this->actingAs($admin)
            ->putJson("/api/series/{$series->id}/sermons", ['sermon_ids' => [$a->id]])
            ->assertOk();

        $this->assertSame([$a->id], $series->fresh()->sermons()->pluck('id')->all());
        $this->assertSame($series->id, $a->fresh()->series_id);
        $this->assertNull($b->fresh()->series_id);
    }
}
