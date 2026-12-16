<?php

declare(strict_types=1);

namespace App\Drivers;

use Carbon\CarbonImmutable;
use Illuminate\Filesystem\Filesystem;

/**
 * Removes what an image build left behind in its scratch folders, the files it staged and the contexts it packed, once
 * no build can still be using it.
 */
final readonly class ImageScratchCleaner
{
    /**
     * How long a scratch folder stays, longer than the longest build.
     */
    private const int KEPT_MINUTES_LIMIT = 60;

    /**
     * The scratch folders, relative to the storage folder.
     */
    private const array SCRATCH_FOLDERS = [
        'app/agent-images/staging',
        'framework/docker-contexts',
    ];

    public function __construct(private Filesystem $files) {}

    /**
     * Removes each scratch folder older than an hour.
     */
    public function __invoke(): void
    {
        $oldest = CarbonImmutable::now()->subMinutes(self::KEPT_MINUTES_LIMIT)->getTimestamp();

        foreach (self::SCRATCH_FOLDERS as $scratch) {
            foreach ($this->foldersIn(storage_path($scratch)) as $folder) {
                if ($this->files->lastModified($folder) < $oldest) {
                    $this->files->deleteDirectory($folder);
                }
            }
        }
    }

    /**
     * The folders inside the scratch folder; none when it is not there.
     *
     * @param  string  $scratch
     * @return array<int, string>
     */
    private function foldersIn(string $scratch): array
    {
        if (! $this->files->isDirectory($scratch)) {
            return [];
        }

        return $this->files->directories($scratch);
    }
}
