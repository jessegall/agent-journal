<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use Closure;
use Composer\Autoload\ClassLoader;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The file walker of the architecture scans: each file is read once, fingerprinted by its content, and its facts are
 * read for every scan at once from the fact cache by that fingerprint; only a scan that has no facts of the file yet
 * judges it, on the file's one parsed tree, and its facts are kept for the next run and every other worker.
 */
final class ScanCache
{
    /**
     * What stands in an anonymous class's name before the file that declares it.
     */
    private const string ANONYMOUS_MARK = "@anonymous\0";

    /**
     * How many files are read and looked up in the fact cache together.
     */
    private const int FILES_PER_BATCH = 250;

    /**
     * The most seconds a worker holds, or waits for, the judging of one batch.
     */
    private const int BATCH_LOCK_SECONDS = 600;

    /**
     * How many files the scans of this process had to parse, for the test that proves unchanged files are skipped.
     */
    private static int $parsedFiles = 0;

    /**
     * Each scan's identity, its key with the version of its code, by its class and key.
     *
     * @var array<string, string>
     */
    private static array $identities = [];

    /**
     * Lets go of what this process remembers of the scans' code; the facts stay in the fact cache.
     */
    public static function forget(): void
    {
        self::$identities = [];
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
     * Hands each file to every scan: a file is read once, and its one tree is shared by every scan that has to judge
     * it.
     *
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<string>  $paths
     * @return list<array<string, list<mixed>>> each scan's findings by path, in the order of the scans
     */
    public static function walk(array $scans, array $paths): array
    {
        $filesByScan = array_fill(0, count($scans), $paths);

        return self::walkScoped($scans, $filesByScan);
    }

    /**
     * Hands each file once to every scan whose files hold it. The file's facts for all those scans are read from the
     * fact cache in one batch by the file's fingerprint; only the scans without facts judge the file, on its one tree.
     *
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<list<string>>  $filesByScan  each scan's files, in the order of the scans
     * @param  (Closure(int, int): void)|null  $onBatch  told the files walked so far and the files in all
     * @return list<array<string, list<mixed>>> each scan's findings by path, in the order of the scans
     */
    public static function walkScoped(array $scans, array $filesByScan, Closure|null $onBatch = null): array
    {
        $identities = array_map(self::identityOf(...), $scans);
        $scansByFile = self::scansByFile($filesByScan);
        /** @var list<array<string, list<mixed>>> $byScan */
        $byScan = array_map(self::emptyFindingsOf(...), $filesByScan);
        $total = count($scansByFile);
        $walked = 0;

        $waiting = [];

        // Parallel workers share the batches: one another worker is judging is passed over and read once it is done.
        foreach (array_chunk($scansByFile, self::FILES_PER_BATCH, true) as $batch) {
            if (! self::walkBatch($byScan, $scans, $identities, $batch, false)) {
                $waiting[] = $batch;

                continue;
            }

            $walked += count($batch);

            if ($onBatch !== null) {
                $onBatch($walked, $total);
            }
        }

        foreach ($waiting as $batch) {
            self::walkBatch($byScan, $scans, $identities, $batch, true);
            $walked += count($batch);

            if ($onBatch !== null) {
                $onBatch($walked, $total);
            }
        }

        return $byScan;
    }

    public static function parsedFiles(): int
    {
        return self::$parsedFiles;
    }

    /**
     * Fills each scan's findings of a batch of files: every key is looked up at once, and the scans whose facts were
     * missing judge their file and write their facts back at once.
     *
     * @param  list<array<string, list<mixed>>>  $byScan
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<string>  $identities
     * @param  array<string, list<int>>  $batch  each file's scans, by their place in the list of scans
     * @param  bool  $isWaiting  whether to wait for a worker judging the same batch, rather than pass the batch over
     *
     * @param-out list<array<string, list<mixed>>> $byScan
     *
     * @return bool whether the batch was walked; false only when another worker judges it and this one does not wait
     */
    private static function walkBatch(
        array &$byScan,
        array $scans,
        array $identities,
        array $batch,
        bool $isWaiting,
    ): bool {
        $codes = [];
        $keys = [];

        foreach ($batch as $path => $indexes) {
            $code = (string) file_get_contents($path);
            $codes[$path] = $code;

            foreach ($indexes as $index) {
                $fingerprint = self::fingerprintOf($scans[$index], $path, $code);
                $checkoutPath = FactCache::checkoutPathOf($path);
                $keys[$path][$index] = FileFingerprint::combined([$identities[$index], $checkoutPath, $fingerprint]);
            }
        }

        $allKeys = array_merge([], ...array_map(array_values(...), array_values($keys)));
        $cached = FactCache::many($allKeys);
        $missing = array_filter($cached, self::isMissing(...));

        if ($missing === []) {
            self::fillFrom($byScan, $keys, $cached);

            return true;
        }

        $lockName = 'scan-batch:'.FileFingerprint::combined(array_keys($missing));
        $lock = FactCache::lock($lockName, self::BATCH_LOCK_SECONDS);

        if (! $lock->get()) {
            if (! $isWaiting) {
                return false;
            }

            $lock->block(self::BATCH_LOCK_SECONDS);
            $cached = FactCache::many($allKeys);
        }

        $made = [];

        foreach ($keys as $path => $keysOfScans) {
            $file = null;

            foreach ($keysOfScans as $index => $key) {
                /** @var list<mixed>|null $facts */
                $facts = $cached[$key] ?? null;

                if (! is_array($facts)) {
                    $file ??= self::parsedFile($path, $codes[$path]);
                    $facts = $scans[$index]->collect($file);
                    $made[$key] = $facts;
                }

                $byScan[$index][$path] = $facts;
            }
        }

        if ($made !== []) {
            FactCache::putMany($made);
        }

        $lock->release();

        return true;
    }

    private static function isMissing(mixed $facts): bool
    {
        return ! is_array($facts);
    }

    /**
     * Fills each scan's findings of a batch from the facts read, every one of them found.
     *
     * @param  list<array<string, list<mixed>>>  $byScan
     * @param  array<string, array<int, string>>  $keys
     * @param  array<string, mixed>  $cached
     *
     * @param-out list<array<string, list<mixed>>> $byScan
     */
    private static function fillFrom(array &$byScan, array $keys, array $cached): void
    {
        foreach ($keys as $path => $keysOfScans) {
            foreach ($keysOfScans as $index => $key) {
                /** @var list<mixed> $facts */
                $facts = $cached[$key];
                $byScan[$index][$path] = $facts;
            }
        }
    }

    /**
     * The fingerprint of what a scan's facts of the file rest on: the file's content, and the content of every other
     * file a dependent scan reads with it.
     *
     * @param  FileScan<mixed>  $scan
     */
    private static function fingerprintOf(FileScan $scan, string $path, string $code): string
    {
        if (! $scan instanceof DependentFileScan) {
            return FileFingerprint::of($code);
        }

        $dependencies = array_values(array_filter($scan->dependenciesOf($path), is_file(...)));
        $contents = array_map(self::contentsOf(...), $dependencies);
        $checkoutPaths = array_map(FactCache::checkoutPathOf(...), $dependencies);

        return FileFingerprint::combined([$code, ...$checkoutPaths, ...$contents]);
    }

    /**
     * Each file with the scans that judge it, by their place in the list of scans.
     *
     * @param  list<list<string>>  $filesByScan
     * @return array<string, list<int>>
     */
    private static function scansByFile(array $filesByScan): array
    {
        $scansByFile = [];

        foreach ($filesByScan as $index => $files) {
            foreach ($files as $path) {
                $scansByFile[$path][] = $index;
            }
        }

        return $scansByFile;
    }

    /**
     * The scan's key with the version of its code, so a changed scan never reads the facts of its old self.
     *
     * @param  FileScan<mixed>  $scan
     */
    private static function identityOf(FileScan $scan): string
    {
        $memoKey = $scan::class."\0".$scan->key();

        return self::$identities[$memoKey] ??= self::versionedKeyOf($scan);
    }

    /**
     * @param  FileScan<mixed>  $scan
     */
    private static function versionedKeyOf(FileScan $scan): string
    {
        $code = self::codeFileOf($scan)->map(fn (string $file) => FileFingerprint::ofFile($file))->getOrElse('');
        $others = $scan instanceof CodeDependentScan ? self::codeOf($scan->codeFiles()) : '';
        $version = $others === '' ? $code : FileFingerprint::combined([$code, $others]);

        return $scan->key().'@'.(substr($version, 0, 12) ?: 'none');
    }

    /**
     * One digest of the code of the files and patterns named, in a steady order.
     *
     * @param  list<string>  $files
     */
    private static function codeOf(array $files): string
    {
        $paths = [];

        foreach ($files as $file) {
            array_push($paths, ...(is_file($file) ? [$file] : (glob($file) ?: [])));
        }

        sort($paths);
        $digests = array_map(fn (string $path) => $path.':'.FileFingerprint::ofFile($path), $paths);

        return $digests === [] ? '' : FileFingerprint::combined($digests);
    }

    /**
     * @param  list<string>  $files
     * @return array<string, list<mixed>>
     */
    private static function emptyFindingsOf(array $files): array
    {
        return array_fill_keys($files, []);
    }

    private static function contentsOf(string $file): string
    {
        return (string) file_get_contents($file);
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
}
