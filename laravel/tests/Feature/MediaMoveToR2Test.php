<?php

namespace Tests\Feature;

use App\Models\Blog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class MediaMoveToR2Test extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Storage::fake('r2');

        config([
            'filesystems.disks.r2.key' => 'key',
            'filesystems.disks.r2.secret' => 'secret',
            'filesystems.disks.r2.bucket' => 'bucket',
            'filesystems.disks.r2.endpoint' => 'https://account.r2.cloudflarestorage.com',
            'filesystems.disks.r2.url' => 'https://cdn.example.com',
        ]);

        $this->admin = User::factory()->create()->assignRole('admin');
    }

    private function localMedia(string $file = 'pic.jpg'): Media
    {
        return $this->admin
            ->addMedia(UploadedFile::fake()->image($file))
            ->toMediaCollection('Media/image');
    }

    /**
     * A model with a non-queued conversion, so generated_conversions is populated.
     */
    private function blogMedia(string $file = 'pic.png'): Media
    {
        $blog = Blog::create([
            'title' => 'Media',
            'content' => '<p>x</p>',
            'status' => 'draft',
            'author_id' => $this->admin->id,
        ]);

        return $blog->addMedia(UploadedFile::fake()->image($file))->toMediaCollection('editor-images');
    }

    private function conversionPath(Media $media, string $name = 'preview'): string
    {
        return $media->getPathRelativeToRoot($name);
    }

    public function test_copying_moves_the_file_and_points_the_record_at_r2(): void
    {
        $media = $this->localMedia();
        $relative = $media->getPathRelativeToRoot();

        $this->assertSame('public', $media->disk);
        Storage::disk('public')->assertExists($relative);

        $this->artisan('media:move-to-r2')->assertSuccessful();

        Storage::disk('r2')->assertExists($relative);
        $this->assertSame('r2', $media->fresh()->disk);
        $this->assertSame('r2', $media->fresh()->conversions_disk);

        // the local file survives unless --delete-local is passed
        Storage::disk('public')->assertExists($relative);
    }

    public function test_record_stays_on_public_when_the_source_file_is_missing(): void
    {
        $media = $this->localMedia();
        Storage::disk('public')->delete($media->getPathRelativeToRoot());

        $this->artisan('media:move-to-r2')->assertSuccessful();

        $this->assertSame('public', $media->fresh()->disk);
        Storage::disk('r2')->assertMissing($media->getPathRelativeToRoot());
    }

    public function test_dry_run_writes_nothing(): void
    {
        $media = $this->localMedia();

        $this->artisan('media:move-to-r2', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame('public', $media->fresh()->disk);
        Storage::disk('r2')->assertMissing($media->getPathRelativeToRoot());
    }

    public function test_delete_local_removes_originals_after_verification(): void
    {
        $media = $this->localMedia();
        $relative = $media->getPathRelativeToRoot();

        $this->artisan('media:move-to-r2', ['--delete-local' => true])->assertSuccessful();

        Storage::disk('r2')->assertExists($relative);
        Storage::disk('public')->assertMissing($relative);
        $this->assertSame('r2', $media->fresh()->disk);
    }

    public function test_generated_conversions_are_copied_and_verified(): void
    {
        $media = $this->blogMedia();
        $conversion = $this->conversionPath($media);

        $this->assertTrue((bool) $media->generated_conversions['preview']);
        Storage::disk('public')->assertExists($conversion);

        $this->artisan('media:move-to-r2')->assertSuccessful();

        Storage::disk('r2')->assertExists($media->getPathRelativeToRoot());
        Storage::disk('r2')->assertExists($conversion);
        $this->assertSame('r2', $media->fresh()->disk);
    }

    public function test_a_missing_conversion_on_the_target_fails_the_record(): void
    {
        $media = $this->blogMedia();
        $conversion = $this->conversionPath($media);

        // the conversion never makes it across
        Storage::disk('public')->delete($conversion);

        $this->artisan('media:move-to-r2')->assertFailed();

        $this->assertSame('public', $media->fresh()->disk);
        Storage::disk('r2')->assertMissing($conversion);
    }

    public function test_conversions_that_were_never_generated_are_not_required(): void
    {
        $media = $this->blogMedia();
        $conversion = $this->conversionPath($media);

        // mark the conversion as never produced, and remove its file
        $media->generated_conversions = ['preview' => false];
        $media->save();
        Storage::disk('public')->delete($conversion);

        $this->artisan('media:move-to-r2')->assertSuccessful();

        $this->assertSame('r2', $media->fresh()->disk);
        Storage::disk('r2')->assertExists($media->getPathRelativeToRoot());
        Storage::disk('r2')->assertMissing($conversion);
    }

    public function test_delete_local_removes_conversion_files_too(): void
    {
        $media = $this->blogMedia();
        $original = $media->getPathRelativeToRoot();
        $conversion = $this->conversionPath($media);

        $this->artisan('media:move-to-r2', ['--delete-local' => true])->assertSuccessful();

        Storage::disk('r2')->assertExists($original);
        Storage::disk('r2')->assertExists($conversion);
        Storage::disk('public')->assertMissing($original);
        Storage::disk('public')->assertMissing($conversion);
    }

    public function test_delete_local_keeps_sources_when_a_conversion_cannot_be_verified(): void
    {
        $media = $this->blogMedia();
        $original = $media->getPathRelativeToRoot();
        $conversion = $this->conversionPath($media);

        Storage::disk('public')->delete($conversion);

        $this->artisan('media:move-to-r2', ['--delete-local' => true])->assertFailed();

        // nothing was verified, so nothing may be deleted
        Storage::disk('public')->assertExists($original);
        $this->assertSame('public', $media->fresh()->disk);
    }

    public function test_verify_only_works_after_local_files_are_deleted(): void
    {
        $media = $this->blogMedia();

        $this->artisan('media:move-to-r2', ['--delete-local' => true])->assertSuccessful();

        Storage::disk('public')->assertMissing($media->getPathRelativeToRoot());
        Storage::disk('public')->assertMissing($this->conversionPath($media));

        // no local source left; verification must rely on R2 alone
        $this->artisan('media:move-to-r2', ['--verify-only' => true])
            ->expectsOutputToContain('verified 2 file(s)')
            ->assertSuccessful();
    }

    public function test_verify_only_reports_objects_missing_from_r2(): void
    {
        $media = $this->blogMedia();
        $this->artisan('media:move-to-r2', ['--delete-local' => true])->assertSuccessful();

        Storage::disk('r2')->delete($this->conversionPath($media));

        $this->artisan('media:move-to-r2', ['--verify-only' => true])->assertFailed();
    }

    public function test_verify_only_detects_a_truncated_object(): void
    {
        $media = $this->localMedia();
        $relative = $media->getPathRelativeToRoot();

        Storage::disk('r2')->put($relative, 'x');
        $media->update(['disk' => 'r2', 'conversions_disk' => 'r2']);

        $this->artisan('media:move-to-r2', ['--verify-only' => true])->assertFailed();
    }

    public function test_no_misleading_cache_message_is_printed(): void
    {
        $this->localMedia();

        $this->artisan('media:move-to-r2')
            ->doesntExpectOutputToContain('cache')
            ->assertSuccessful();
    }
}
