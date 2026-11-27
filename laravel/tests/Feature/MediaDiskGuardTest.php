<?php

namespace Tests\Feature;

use Tests\TestCase;

class MediaDiskGuardTest extends TestCase
{
    public function test_local_environment_refuses_the_r2_disk(): void
    {
        // The guard lives in AppServiceProvider::boot(), which already ran for
        // this app. Re-run the check directly so the assertion is about the
        // logic rather than about the suite's own disk settings.
        $this->app['env'] = 'local';
        config(['media-library.disk_name' => 'r2']);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('refused in the local/testing environment');

        $provider = new \App\Providers\AppServiceProvider($this->app);
        $provider->boot();
    }

    public function test_local_environment_allows_a_non_r2_disk(): void
    {
        $this->app['env'] = 'local';
        config(['media-library.disk_name' => 'public']);

        $provider = new \App\Providers\AppServiceProvider($this->app);
        $provider->boot();

        $this->assertTrue(true);
    }

    public function test_production_environment_allows_the_r2_disk(): void
    {
        $this->app['env'] = 'production';
        config(['media-library.disk_name' => 'r2']);

        $provider = new \App\Providers\AppServiceProvider($this->app);
        $provider->boot();

        $this->assertTrue(true);
    }
}
