<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Files\Jobs\TemporaryFolderCleaner;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Leaves the folder of a class behind as a stopped journal does, for the test of that class.
 *
 * @phpstan-require-extends EngineTestCase
 */
trait LeavesTemporaryFolders
{
    /**
     * Checks that a folder in the parent goes once its last use is longer ago than the seconds, and not before.
     *
     * @param  string  $parent
     * @param  int  $seconds
     * @param  string  $prefix  how the name of the folder starts
     * @param  string  $writtenFile  the file whose time is that of the last use; empty for the folder itself
     */
    private function assertLeftFoldersGo(
        string $parent,
        int $seconds,
        string $prefix = '',
        string $writtenFile = '',
    ): void {
        $old = $this->leftFolder("{$parent}/{$prefix}", $seconds + 60, $writtenFile);
        $used = $this->leftFolder("{$parent}/{$prefix}", $seconds - 60, $writtenFile);

        $this->app->call([new TemporaryFolderCleaner(), 'handle']);

        $this->assertDirectoryDoesNotExist($old);
        $this->assertDirectoryExists($used);
    }

    /**
     * A folder that was last used the seconds ago, which the test removes at its end.
     *
     * @param  string  $start  how its path starts
     * @param  int  $secondsAgo
     * @param  string  $writtenFile
     * @return string
     */
    private function leftFolder(string $start, int $secondsAgo, string $writtenFile = ''): string
    {
        $files = new Filesystem();
        $folder = $start.Str::lower((string) Str::ulid());

        $files->ensureDirectoryExists($folder);

        $this->beforeApplicationDestroyed(static fn () => $files->deleteDirectory($folder));

        if ($writtenFile !== '') {
            $files->put("{$folder}/{$writtenFile}", 'FROM scratch');
        }

        touch(rtrim("{$folder}/{$writtenFile}", '/'), now()->subSeconds($secondsAgo)->getTimestamp());

        return $folder;
    }
}
