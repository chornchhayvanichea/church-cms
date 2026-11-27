<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tests must never write into the developer's real upload directory.
     * phpunit.xml pins MEDIA_DISK=public, so the public disk is repointed at a
     * throwaway root instead of being faked (faking would drop its `url`).
     */
    protected function setUp(): void
    {
        parent::setUp();

        $root = storage_path('framework/testing/disks/public');

        File::deleteDirectory($root);
        File::ensureDirectoryExists($root);

        config(['filesystems.disks.public.root' => $root]);
        Storage::forgetDisk('public');
    }
}
