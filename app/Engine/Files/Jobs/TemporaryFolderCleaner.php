<?php

declare(strict_types=1);

namespace App\Engine\Files\Jobs;

use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Removes the temporary folders whose work stopped half way, once nothing can still be using them. A worker does it, as
 * the scheduler may only read the folders shared with agents.
 */
#[RunEvery(60)]
#[Queue('long'), Connection('long')]
final class TemporaryFolderCleaner implements ShouldQueue
{
    use Queueable;

    /**
     * Removes each folder that is kept no longer. One that cannot be removed holds up no other.
     */
    public function handle(Journal $journal, Filesystem $files): void
    {
        foreach ($journal->extensions()->implementing(TemporaryFolderSource::class)->make() as $source) {
            foreach ($source->temporaryFolders() as $folder) {
                rescue(static fn () => self::removeOld($folder, $files));
            }
        }
    }

    /**
     * Removes those that were last used longer ago than they are kept.
     */
    private static function removeOld(TemporaryFolder $folder, Filesystem $files): void
    {
        if (! $files->isDirectory($folder->parent)) {
            return;
        }

        $oldest = CarbonImmutable::now()->subSeconds($folder->keptSeconds)->getTimestamp();

        foreach ($files->directories($folder->parent) as $path) {
            if ($folder->covers(basename($path)) && self::lastUseOf($path, $folder, $files) < $oldest) {
                $files->deleteDirectory($path);
            }
        }
    }

    /**
     * When the folder at the path was last used, as a timestamp: that of the file written at every use, or its own.
     */
    private static function lastUseOf(string $path, TemporaryFolder $folder, Filesystem $files): int
    {
        foreach ($folder->writtenFile as $name) {
            if ($files->isFile("{$path}/{$name}")) {
                return $files->lastModified("{$path}/{$name}");
            }
        }

        return $files->lastModified($path);
    }
}
