<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use App\Support\Reflection\Reflector;

/**
 * Keeps each file's findings per scan on disk, keyed by path and content hash, so a run parses only changed files; a
 * file with unchanged time and size is not even hashed. Parallel workers each write a whole new cache file and rename
 * it into place.
 */
final class ScanCache
{
    /**
     * How many files the scans of this process had to parse, for the test that proves unchanged files are skipped.
     */
    /**
     * How many seconds after its last change a file's stamp is trusted, past the one-second precision of a
     * modification time and a small difference between the clock of a container and of the disk it reads.
     */
    private const int RACY_SECONDS = 2;

    private static int $parsedFiles = 0;

    /**
     * Each cache file this process read or wrote, so a second scan of the same kind reads it from memory.
     *
     * @var array<string, array<string, array{hash: string, stamp?: string, findings: list<mixed>}>>
     */
    private static array $loaded = [];

    /**
     * The cache folders this process already cleared of their scan's older code.
     *
     * @var array<string, true>
     */
    private static array $cleared = [];

    /**
     * Lets go of the cache files read into memory; a later scan reads its file from disk again.
     */
    public static function forget(): void
    {
        self::$loaded = [];
    }

    /**
     * @template TFinding
     *
     * @param  FileScan<TFinding>  $scan
     * @param  list<string>  $paths
     * @return list<TFinding>
     */
    public static function findings(FileScan $scan, array $paths): array
    {
        return array_merge([], ...array_values(self::findingsByFile($scan, $paths)));
    }

    /**
     * The scan's findings for every PHP file under the folders, keyed by file path.
     *
     * @template TFinding
     *
     * @param  FileScan<TFinding>  $scan
     * @param  list<string>  $folders
     * @return array<string, list<TFinding>>
     */
    public static function findingsInFolders(FileScan $scan, array $folders): array
    {
        return self::findingsByFile($scan, DomainFileReader::in($folders));
    }

    /**
     * @template TFinding
     *
     * @param  FileScan<TFinding>  $scan
     * @param  list<string>  $paths
     * @return array<string, list<TFinding>> each path's findings
     */
    public static function findingsByFile(FileScan $scan, array $paths): array
    {
        // A file changed earlier in this process must be stated afresh, not from PHP's stat cache.
        clearstatcache();
        $cacheFolder = self::cacheFolderFor($scan);
        $folders = [];

        foreach ($paths as $path) {
            $folders[dirname($path)][] = $path;
        }

        $byFile = array_fill_keys($paths, []);

        foreach ($folders as $folder => $files) {
            $cacheFile = $cacheFolder.'/'.substr(sha1($folder), 0, 12).'.cache';

            foreach (self::findingsInFolder($scan, $files, $cacheFile) as $path => $findings) {
                $byFile[$path] = $findings;
            }
        }

        return $byFile;
    }

    /**
     * The existing files a scan's findings in this file also depend on.
     *
     * @param  FileScan<mixed>  $scan
     * @return list<string>
     */
    private static function dependenciesOf(FileScan $scan, string $path): array
    {
        if (! $scan instanceof DependentFileScan) {
            return [];
        }

        return array_values(array_filter($scan->dependenciesOf($path), is_file(...)));
    }

    /**
     * @template TFinding
     *
     * @param  FileScan<TFinding>  $scan
     * @param  list<string>  $paths
     * @return array<string, list<TFinding>>
     */
    private static function findingsInFolder(FileScan $scan, array $paths, string $cacheFile): array
    {
        $stored = self::read($cacheFile);
        $byFile = [];
        $changed = false;

        foreach ($paths as $path) {
            $judged = [$path, ...self::dependenciesOf($scan, $path)];
            $stamps = [];
            $modified = 0;

            foreach ($judged as $file) {
                $mtime = filemtime($file);
                $modified = max($modified, (int) $mtime);
                $stamps[] = $mtime.':'.filesize($file);
            }

            $stamp = implode(',', $stamps);

            if (($stored[$path]['stamp'] ?? null) !== $stamp) {
                $contents = array_map(fn (string $file) => (string) file_get_contents($file), $judged);
                $content = $contents[0];
                $hash = sha1(implode("\0", $contents));

                if (($stored[$path]['hash'] ?? null) !== $hash) {
                    self::$parsedFiles++;
                    $findings = $scan->resultsIn(ParsedFile::fromCode($path, $content));
                    $stored[$path] = ['hash' => $hash, 'findings' => $findings];
                }

                // A file written within a second of its reading may change again without its stamp changing, so its
                // stamp is kept only once that time has passed; until then its content hash is compared on each read.
                $stored[$path]['stamp'] = $modified < time() - self::RACY_SECONDS ? $stamp : '';
                $changed = true;
            }

            $byFile[$path] = $stored[$path]['findings'];
        }

        if ($changed) {
            // A file that is gone, such as one a move renamed, keeps no entry, so the cache holds only what exists.
            self::write($cacheFile, array_filter($stored, is_file(...), ARRAY_FILTER_USE_KEY));
        }

        return $byFile;
    }

    public static function parsedFiles(): int
    {
        return self::$parsedFiles;
    }

    /**
     * The folder of the scan's cache files: one folder per scan, and in it one per version of the scan's code, so a
     * changed scan never reads the findings of its old self.
     *
     * @param  FileScan<mixed>  $scan
     */
    private static function cacheFolderFor(FileScan $scan): string
    {
        $code = Reflector::of($scan)->fileName()->map(fn (string $file) => (string) sha1_file($file))->getOrElse('');
        $key = preg_replace('/[^a-z0-9_.-]+/i', '-', $scan->key());

        return dirname(__DIR__, 3).'/storage/framework/testing/scan-cache/'.$key.'/'.(substr($code, 0, 12) ?: 'none');
    }

    /**
     * @return array<string, array{hash: string, stamp?: string, findings: list<mixed>}>
     */
    private static function read(string $cacheFile): array
    {
        if (isset(self::$loaded[$cacheFile])) {
            return self::$loaded[$cacheFile];
        }

        if (! is_file($cacheFile)) {
            return [];
        }

        $stored = @unserialize((string) file_get_contents($cacheFile));
        // A cache read stays fresh, so the prune of untouched scan caches keeps it.
        @touch($cacheFile);

        return self::$loaded[$cacheFile] = is_array($stored) ? $stored : [];
    }

    /**
     * @param  array<string, array{hash: string, stamp?: string, findings: list<mixed>}>  $findings
     */
    private static function write(string $cacheFile, array $findings): void
    {
        if (! is_dir(dirname($cacheFile))) {
            @mkdir(dirname($cacheFile), 0777, true);
        }

        self::removeOlderVersions($cacheFile);
        $temporary = $cacheFile.'.'.getmypid().'.'.bin2hex(random_bytes(4));
        file_put_contents($temporary, serialize($findings));
        rename($temporary, $cacheFile);
        self::$loaded[$cacheFile] = $findings;
    }

    /**
     * Removes, once a process, the folders of the scan's older code, which no scan reads again.
     */
    private static function removeOlderVersions(string $cacheFile): void
    {
        $current = dirname($cacheFile);

        if (isset(self::$cleared[$current])) {
            return;
        }

        self::$cleared[$current] = true;

        foreach (glob(dirname($current).'/*', GLOB_ONLYDIR) ?: [] as $older) {
            if ($older !== $current) {
                array_map(fn (string $file) => @unlink($file), glob("{$older}/*") ?: []);
                @rmdir($older);
            }
        }
    }
}
