<?php

declare(strict_types=1);

namespace Tests\Support\Storage;

use FilesystemIterator;
use Illuminate\Support\Str;
use SplFileInfo;

/**
 * The tests' own corner of storage/framework/testing: each test's temporary files live in a folder of its process,
 * removed when the test ends, and every six hours a run removes the kept scan caches and leftover files that no
 * run touched for some days.
 */
final class TestStorage
{
    private const string FOLDER = 'storage/framework/testing';

    /**
     * The folders a run keeps between runs, each pruned of what no run touched for a while.
     */
    private const array KEPT_FOLDERS = ['scan-cache', 'disks', 'installation', self::TEST_FILES];

    /**
     * The folder of each test process's temporary files.
     */
    private const string TEST_FILES = 'test-files';

    /**
     * The one folder for what the tests, and the scripts they run, put in the temporary folder of the system. It stays
     * outside the project, as a file there is slower to reach.
     */
    private const string SYSTEM_FILES = '/tmp/journal-tests';

    /**
     * The file the architecture test adds its progress to.
     */
    private const string PROGRESS_LOG = 'storage/framework/architecture-progress.log';

    /**
     * How long a leftover file may go untouched before a prune removes it, past the longest test that may still use it.
     */
    private const int LEFTOVER_SECONDS = 3600;

    /**
     * How long a kept tree or scan cache may go untouched before a prune removes it.
     */
    private const int UNTOUCHED_DAYS = 3;

    private const int SECONDS_A_DAY = 86400;

    /**
     * How long after one prune the next is due.
     */
    private const int SECONDS_BETWEEN_PRUNES = 6 * 3600;

    private const string PRUNED_MARKER = 'pruned.at';

    /**
     * A new temporary file's path for the running test, relative to the project; its folder is removed when the test
     * ends.
     */
    public static function temporaryFile(string $name, string $extension): string
    {
        $random = Str::lower(Str::random(8));

        return self::testFolder()."/{$name}-{$random}.{$extension}";
    }

    /**
     * Removes the running test's temporary files.
     */
    public static function clearTestFiles(): void
    {
        $projectRoot = dirname(__DIR__, 3);

        self::remove("{$projectRoot}/".self::testFolder());
    }

    /**
     * Sends every temporary file of this run and of what it starts to the tests' own folder. It has to come before the
     * first temporary file, as PHP looks the folder up once.
     */
    public static function useSystemFolder(): void
    {
        if (! is_dir(self::SYSTEM_FILES)) {
            @mkdir(self::SYSTEM_FILES, 0o777, true);
        }

        putenv('TMPDIR='.self::SYSTEM_FILES);
    }

    /**
     * Removes, at most every six hours, the scan caches untouched for some days and every leftover file of the
     * folder that is not one it keeps.
     */
    public static function pruneWhenDue(string $projectRoot): void
    {
        $root = "{$projectRoot}/".self::FOLDER;
        $marker = "{$root}/".self::PRUNED_MARKER;

        if (! self::isDue($marker)) {
            return;
        }

        @touch($marker);

        $oldest = time() - self::UNTOUCHED_DAYS * self::SECONDS_A_DAY;

        self::pruneScanCaches("{$root}/scan-cache", $oldest);
        self::pruneLeftovers($root, time() - self::LEFTOVER_SECONDS);
        self::pruneLeftovers("{$root}/".self::TEST_FILES, time() - self::LEFTOVER_SECONDS);
        self::pruneLeftovers(self::SYSTEM_FILES, time() - self::LEFTOVER_SECONDS);
        self::removeUntouched("{$projectRoot}/".self::PROGRESS_LOG, time() - self::LEFTOVER_SECONDS);
    }

    /**
     * @return string
     */
    private static function testFolder(): string
    {
        return self::FOLDER.'/'.self::TEST_FILES.'/'.getmypid();
    }

    /**
     * @param  string  $marker
     * @return bool
     */
    private static function isDue(string $marker): bool
    {
        if (! is_dir(dirname($marker))) {
            return false;
        }

        $prunedAt = is_file($marker) ? (int) filemtime($marker) : 0;

        return $prunedAt < time() - self::SECONDS_BETWEEN_PRUNES;
    }

    /**
     * Removes the file when nothing was written to it since the time.
     */
    private static function removeUntouched(string $file, int $oldest): void
    {
        if (is_file($file) && (int) filemtime($file) < $oldest) {
            @unlink($file);
        }
    }

    /**
     * Removes each version folder of a scan whose cache files were all untouched since the oldest time kept.
     */
    private static function pruneScanCaches(string $folder, int $oldest): void
    {
        foreach (self::entriesOf($folder) as $scan) {
            foreach (self::entriesOf($scan->getPathname()) as $version) {
                if (self::lastTouched($version->getPathname()) < $oldest) {
                    self::remove($version->getPathname());
                }
            }

            if (self::entriesOf($scan->getPathname()) === []) {
                @rmdir($scan->getPathname());
            }
        }
    }

    /**
     * @param  string  $folder
     * @return int
     */
    private static function lastTouched(string $folder): int
    {
        $times = array_map(self::modifiedTime(...), self::entriesOf($folder));

        return max([0, ...$times]);
    }

    /**
     * @param  SplFileInfo  $entry
     * @return int
     */
    private static function modifiedTime(SplFileInfo $entry): int
    {
        return (int) $entry->getMTime();
    }

    /**
     * Removes each file and folder of the folder that a run does not keep and nothing touched since the oldest time
     * kept, such as the temporary files of a test that stopped before it ended; a hidden file such as the folder's
     * .gitignore stays.
     */
    private static function pruneLeftovers(string $folder, int $oldest): void
    {
        foreach (self::entriesOf($folder) as $entry) {
            $isHidden = str_starts_with($entry->getFilename(), '.');
            $isKept = $isHidden || in_array($entry->getFilename(), [...self::KEPT_FOLDERS, self::PRUNED_MARKER], true);

            if (! $isKept && $entry->getMTime() < $oldest) {
                self::remove($entry->getPathname());
            }
        }
    }

    /**
     * @param  string  $folder
     * @return list<SplFileInfo>
     */
    private static function entriesOf(string $folder): array
    {
        if (! is_dir($folder)) {
            return [];
        }

        $entries = [];

        foreach (new FilesystemIterator($folder) as $entry) {
            if ($entry instanceof SplFileInfo) {
                $entries[] = $entry;
            }
        }

        return $entries;
    }

    /**
     * @param  string  $path
     * @return void
     */
    private static function remove(string $path): void
    {
        if (is_file($path) || is_link($path)) {
            @unlink($path);

            return;
        }

        if (! is_dir($path)) {
            return;
        }

        foreach (self::entriesOf($path) as $entry) {
            self::remove($entry->getPathname());
        }

        @rmdir($path);
    }
}
