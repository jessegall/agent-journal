<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use Composer\Autoload\ClassLoader;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The file walker of the architecture scans: each file is read once and handed to every scan in turn, and each scan's
 * findings are kept per file on disk, keyed by path and content hash, so a run parses only changed files; a file with
 * unchanged time and size is not even hashed. Parallel workers each write a whole new cache file and rename it into
 * place.
 */
final class ScanCache
{
    /**
     * How many seconds after its last change a file's stamp is trusted, past the one-second precision of a
     * modification time and a small difference between the clock of a container and of the disk it reads.
     */
    private const int RACY_SECONDS = 2;

    /**
     * What stands in an anonymous class's name before the file that declares it.
     */
    private const string ANONYMOUS_MARK = "@anonymous\0";

    /**
     * How many files the scans of this process had to parse, for the test that proves unchanged files are skipped.
     */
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
        /** @var array<string, list<TFinding>> $byFile */
        $byFile = self::walk([$scan], $paths)[0];

        return $byFile;
    }

    /**
     * Hands each file to every scan in turn: a file is read once and its one tree is shared by every scan that has to
     * judge it again, while each scan keeps its own findings per file.
     *
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<string>  $paths
     * @return list<array<string, list<mixed>>> each scan's findings by path, in the order of the scans
     */
    public static function walk(array $scans, array $paths): array
    {
        // A file changed earlier in this process must be stated afresh, not from PHP's stat cache.
        clearstatcache();
        $folders = [];

        foreach ($paths as $path) {
            $folders[dirname($path)][] = $path;
        }

        $byScan = array_fill(0, count($scans), array_fill_keys($paths, []));

        foreach ($folders as $folder => $files) {
            foreach (self::walkFolder($scans, $folder, $files) as $index => $findings) {
                $byScan[$index] = array_replace($byScan[$index], $findings);
            }
        }

        return $byScan;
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
     * Each scan's findings in one folder's files, read from its cache file and judged again only where a file changed.
     *
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<string>  $paths
     * @return list<array<string, list<mixed>>>
     */
    private static function walkFolder(array $scans, string $folder, array $paths): array
    {
        $folderKey = substr(sha1($folder), 0, 12);
        $cacheFiles = array_map(fn (FileScan $scan) => self::cacheFolderFor($scan).'/'.$folderKey.'.cache', $scans);
        $stored = array_map(self::read(...), $cacheFiles);
        $changed = array_fill(0, count($scans), false);
        $byScan = array_fill(0, count($scans), []);

        foreach ($paths as $path) {
            $file = null;

            foreach ($scans as $index => $scan) {
                $judged = [$path, ...self::dependenciesOf($scan, $path)];
                [$stamp, $modified] = self::stampOf($judged);

                if (($stored[$index][$path]['stamp'] ?? null) !== $stamp) {
                    $contents = array_map(fn (string $judgedFile) => (string) file_get_contents($judgedFile), $judged);
                    $hash = sha1(implode("\0", $contents));

                    if (($stored[$index][$path]['hash'] ?? null) !== $hash) {
                        $file ??= self::parsedFile($path, $contents[0]);
                        $findings = $scan->resultsIn($file);
                        $stored[$index][$path] = ['hash' => $hash, 'findings' => $findings];
                    }

                    // A file written within a second of its reading may change again without its stamp changing, so
                    // its stamp is kept only once that time has passed; until then its content hash is compared.
                    $stored[$index][$path]['stamp'] = $modified < time() - self::RACY_SECONDS ? $stamp : '';
                    $changed[$index] = true;
                }

                $byScan[$index][$path] = $stored[$index][$path]['findings'];
            }
        }

        foreach (array_keys(array_filter($changed)) as $index) {
            // A file that is gone, such as one a move renamed, keeps no entry, so the cache holds only what exists.
            self::write($cacheFiles[$index], array_filter($stored[$index], is_file(...), ARRAY_FILTER_USE_KEY));
        }

        return $byScan;
    }

    /**
     * The file a scan judges, counted once however many scans judge it.
     */
    private static function parsedFile(string $path, string $code): ParsedFile
    {
        self::$parsedFiles++;

        return ParsedFile::fromCode($path, $code);
    }

    /**
     * The stamp of the judged files, their times and sizes, and the latest time one of them changed.
     *
     * @param  list<string>  $judged
     * @return array{string, int}
     */
    private static function stampOf(array $judged): array
    {
        $stamps = [];
        $modified = 0;

        foreach ($judged as $file) {
            $mtime = filemtime($file);
            $modified = max($modified, (int) $mtime);
            $stamps[] = $mtime.':'.filesize($file);
        }

        return [implode(',', $stamps), $modified];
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
        $code = self::codeFileOf($scan)->map(fn (string $file) => (string) sha1_file($file))->getOrElse('');
        $key = preg_replace('/[^a-z0-9_.-]+/i', '-', $scan->key());

        return dirname(__DIR__, 3).'/storage/framework/testing/scan-cache/'.$key.'/'.(substr($code, 0, 12) ?: 'none');
    }

    /**
     * The file that declares the scan's class, found by the class loader; an anonymous class names its own file.
     *
     * @param  FileScan<mixed>  $scan
     * @return Option<string>
     */
    private static function codeFileOf(FileScan $scan): Option
    {
        $class = $scan::class;
        $anonymousAt = strpos($class, self::ANONYMOUS_MARK);

        if ($anonymousAt !== false) {
            $declared = substr($class, $anonymousAt + strlen(self::ANONYMOUS_MARK));

            return new Some(substr($declared, 0, (int) strrpos($declared, ':')));
        }

        foreach (ClassLoader::getRegisteredLoaders() as $loader) {
            $file = $loader->findFile($class);

            if ($file !== false) {
                return new Some((string) realpath($file));
            }
        }

        return None::create();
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
