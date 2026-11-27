<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class MoveMediaToR2 extends Command
{
    protected $signature = 'media:move-to-r2
        {--dry-run : Report what would move without writing anything}
        {--verify-only : Only re-check rows already marked as r2}
        {--delete-local : Delete the source files once every R2 copy is verified}';

    protected $description = 'Copy media stored on the local disk to the R2 disk and point the records at it';

    private const TARGET_DISK = 'r2';

    private const SOURCE_DISK = 'public';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $verifyOnly = (bool) $this->option('verify-only');
        $deleteLocal = (bool) $this->option('delete-local');

        if (! config('filesystems.disks.'.self::TARGET_DISK.'.bucket')) {
            $this->error('The r2 disk is not configured (missing R2_BUCKET).');

            return self::FAILURE;
        }

        $rows = Media::query()
            ->where('disk', $verifyOnly ? self::TARGET_DISK : self::SOURCE_DISK)
            ->get();

        if ($rows->isEmpty()) {
            $this->info($verifyOnly ? 'Nothing to verify.' : 'Nothing to move.');

            return self::SUCCESS;
        }

        $moved = 0;
        $verified = 0;
        $skipped = 0;
        $failed = 0;

        foreach ($rows as $media) {
            $paths = $this->filesOf($media);
            $source = Storage::disk(self::SOURCE_DISK);
            $label = "#{$media->id} {$media->file_name}";

            if (! $verifyOnly) {
                if (! $source->exists($paths[0])) {
                    $this->warn("{$label}: source file missing on ".self::SOURCE_DISK.', skipped');
                    $skipped++;

                    continue;
                }

                if ($dryRun) {
                    $this->line("{$label}: would copy ".count($paths).' file(s) → '.self::TARGET_DISK);
                    $moved++;

                    continue;
                }

                try {
                    foreach ($paths as $path) {
                        if ($source->exists($path)) {
                            Storage::disk(self::TARGET_DISK)->put($path, $source->get($path));
                        }
                    }
                } catch (\Throwable $e) {
                    $this->error("{$label}: {$e->getMessage()}");
                    $failed++;

                    continue;
                }
            }

            $problems = $this->verifyOnTarget($media, $paths);

            if ($problems !== []) {
                foreach ($problems as $problem) {
                    $this->error("{$label}: {$problem}");
                }

                if (! $verifyOnly) {
                    $this->warn("{$label}: record left on ".self::SOURCE_DISK);
                }

                $failed++;

                continue;
            }

            if ($verifyOnly) {
                $this->info("{$label}: verified ".count($paths).' file(s) on '.self::TARGET_DISK);
                $verified++;

                continue;
            }

            // every file is confirmed on R2, so it is now safe to repoint the record
            $media->disk = self::TARGET_DISK;
            $media->conversions_disk = self::TARGET_DISK;
            $media->save();

            if ($deleteLocal) {
                foreach ($paths as $path) {
                    if ($source->exists($path)) {
                        $source->delete($path);
                    }
                }
            }

            $this->info("{$label}: moved ".count($paths).' file(s) to '.self::TARGET_DISK
                .($deleteLocal ? ', local copies removed' : ''));
            $moved++;
        }

        $this->newLine();
        $this->line($verifyOnly
            ? "verified: {$verified}, failed: {$failed}"
            : "moved: {$moved}, skipped: {$skipped}, failed: {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * The original file plus every conversion that was actually generated.
     *
     * @return array<int, string>
     */
    private function filesOf(Media $media): array
    {
        $paths = [$media->getPathRelativeToRoot()];

        foreach ($this->generatedConversions($media) as $conversion) {
            $paths[] = $media->getPathRelativeToRoot($conversion);
        }

        return array_values(array_unique($paths));
    }

    /**
     * @return array<int, string>
     */
    private function generatedConversions(Media $media): array
    {
        // false means the conversion never ran, so there is no file to move
        return array_keys(array_filter((array) $media->generated_conversions));
    }

    /**
     * Check every file on the target disk. Sizes fall back to the value recorded
     * at upload, so this still works after the local copies have been deleted.
     *
     * @param  array<int, string>  $paths
     * @return array<int, string> problems found, empty when everything checks out
     */
    private function verifyOnTarget(Media $media, array $paths): array
    {
        $target = Storage::disk(self::TARGET_DISK);
        $source = Storage::disk(self::SOURCE_DISK);
        $original = $media->getPathRelativeToRoot();
        $problems = [];

        foreach ($paths as $path) {
            if (! $target->exists($path)) {
                $problems[] = "{$path} is missing on ".self::TARGET_DISK;

                continue;
            }

            $expected = $source->exists($path)
                ? (int) $source->size($path)
                : ($path === $original && $media->size ? (int) $media->size : null);

            if ($expected !== null && (int) $target->size($path) !== $expected) {
                $problems[] = "{$path} size mismatch on ".self::TARGET_DISK;
            }
        }

        return $problems;
    }
}
