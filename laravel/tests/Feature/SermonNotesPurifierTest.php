<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SermonNotesPurifierTest extends TestCase
{
    use RefreshDatabase;

    public function test_sermon_notes_are_purified_on_store(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $response = $this->actingAs($admin)->postJson('/api/sermons', [
            'title' => 'Grace',
            'speaker' => 'Pastor',
            'sermon_date' => '2026-01-01 10:00:00',
            'notes' => '<p>hello<script>alert(1)</script><b onclick="x()">bold</b></p>',
        ]);

        $response->assertCreated();

        $notes = $response->json('data.notes');
        $this->assertStringNotContainsString('<script', $notes);
        $this->assertStringNotContainsString('onclick', $notes);
        $this->assertStringContainsString('hello', $notes);
    }

    public function test_sermon_notes_are_purified_on_update(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $response = $this->actingAs($admin)->postJson('/api/sermons', [
            'title' => 'Grace',
            'speaker' => 'Pastor',
            'sermon_date' => '2026-01-01 10:00:00',
            'notes' => '<p>ok</p>',
        ]);

        $id = $response->json('data.id');

        $response = $this->actingAs($admin)->putJson("/api/sermons/{$id}", [
            'notes' => '<img src=x onerror=alert(1)>updated',
        ]);

        $response->assertOk();
        $notes = $response->json('data.notes');
        $this->assertStringNotContainsString('onerror', $notes);
        $this->assertStringContainsString('updated', $notes);
    }
}
