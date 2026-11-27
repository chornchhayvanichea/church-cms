<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class R2DiskTest extends TestCase
{
    public function test_r2_disk_uses_cloudflare_endpoint_and_auto_region(): void
    {
        config([
            'filesystems.disks.r2.key' => 'key',
            'filesystems.disks.r2.secret' => 'secret',
            'filesystems.disks.r2.bucket' => 'bucket',
            'filesystems.disks.r2.endpoint' => 'https://account.r2.cloudflarestorage.com',
            'filesystems.disks.r2.url' => 'https://cdn.example.com',
        ]);
        Storage::forgetDisk('r2');

        $disk = Storage::disk('r2');
        $adapter = $disk->getAdapter();

        $client = (fn () => $this->client)->call($adapter);

        $this->assertSame('https://account.r2.cloudflarestorage.com', (string) $client->getEndpoint());
        $this->assertSame('auto', $client->getRegion());
        $this->assertSame('https://cdn.example.com/9/pic.jpg', $disk->url('9/pic.jpg'));
    }

    public function test_media_library_disk_defaults_to_local_public(): void
    {
        $this->assertSame('public', config('media-library.disk_name'));
    }
}
