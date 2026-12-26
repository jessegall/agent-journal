<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Composer\Autoload\ClassLoader;
use Illuminate\Contracts\Cache\Lock;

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
     * How many files are judged together.
     */
    private const int FILES_PER_BATCH = 250;

    /**
     * Of how many files a scan's stored facts are read together.
     */
    private const int FILES_PER_READ = 4000;

    /**
     * The most seconds a worker holds, or waits for, the judging of one batch.
     */
    private const int BATCH_LOCK_SECONDS = 120;

    /**
     * The fact cache key of the stamp a completed walk leaves, and how long it is kept.
     */
    private const string WALK_STAMP_KEY = 'walk-stamp';

    private const int WALK_STAMP_SECONDS = 7 * 24 * 3600;

    /**
     * The fact cache key of a walk run's shared batch counter, followed by the run's id.
     */
    private const string WALK_QUEUE_KEY = 'walk-queue:';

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
     * Each file this process read, by its path: a file is read once, however many scans judge it.
     *
     * @var array<string, string>
     */
    private static array $codes = [];

    /**
     * Each file's fingerprint of its path in the checkout and its content, by its path, made once.
     *
     * @var array<string, string>
     */
    private static array $fingerprints = [];

    /**
     * The locks this process holds while it makes the facts of a file, by the file's fingerprint.
     *
     * @var array<string, Lock>
     */
    private static array $heldFiles = [];

    /**
     * Lets go of what this process remembers of the scans' code and the files it read; the facts stay in the fact
     * cache.
     */
    public static function forget(): void
    {
        self::$identities = [];
        self::$codes = [];
        self::$fingerprints = [];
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
        /**
         * @var array<string, list<TFinding>> $byFile
         */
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
     * Hands each file once to every scan whose files hold it. Each scan's facts are read from the fact cache by the
     * files' fingerprints; only the scans without facts of a file judge it, on its one tree.
     *
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<list<string>>  $filesByScan  each scan's files, in the order of the scans
     * @param  (Closure(int, int): void)|null  $onBatch  told the files walked so far and the files in all
     * @return list<array<string, list<mixed>>> each scan's findings by path, in the order of the scans
     */
    public static function walkScoped(array $scans, array $filesByScan, Closure|null $onBatch = null): array
    {
        $identities = array_map(self::identityOf(...), $scans);
        /**
         * @var list<array<string, list<mixed>>> $byScan
         */
        $byScan = array_map(self::emptyFindingsOf(...), $filesByScan);
        $missing = [];

        foreach ($scans as $index => $scan) {
            $missing[] = self::fillKept($byScan[$index], $scan, $identities[$index], $filesByScan[$index]);
        }

        $scansByFile = self::scansByFile($missing);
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

    /**
     * Fills in the facts the fact cache holds of the scan's files, and gives the files it holds none of.
     *
     * @param  array<string, list<mixed>>  $findings
     * @param  FileScan<mixed>  $scan
     * @param  string  $identity
     * @param  list<string>  $files
     *
     * @param-out array<string, list<mixed>> $findings
     *
     * @return list<string>
     */
    private static function fillKept(array &$findings, FileScan $scan, string $identity, array $files): array
    {
        $missing = [];
        // The fingerprint of a file is the same for every scan that reads nothing beside it.
        $known = $scan instanceof DependentFileScan ? [] : self::$fingerprints;

        foreach (array_chunk($files, self::FILES_PER_READ) as $chunk) {
            $fileRead = microtime(true);
            $fingerprints = [];

            foreach ($chunk as $path) {
                $fingerprints[$path] = $known[$path] ?? self::fingerprintOf($scan, $path, self::contentsOf($path));
            }

            WalkTimer::add('file reads', $fileRead);

            $factRead = microtime(true);

            foreach (FactCache::many([$identity => $fingerprints])[$identity] as $path => $facts) {
                if ($facts === null) {
                    $missing[] = $path;
                } elseif ($facts !== []) {
                    $findings[$path] = $facts;
                }
            }

            WalkTimer::add('fact cache reads', $factRead);
        }

        return $missing;
    }

    /**
     * Fills the fact cache like warmScoped(), unless a walk of the same scans over the same files, by each file's path,
     * size and change time and each scan's version, already completed: then nothing is read at all.
     *
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<list<string>>  $filesByScan
     * @param  (Closure(int, int): void)|null  $onBatch
     * @return bool whether it walked; false when the stamp of a completed walk matched
     */
    public static function warmUnlessDone(array $scans, array $filesByScan, Closure|null $onBatch = null): bool
    {
        $stamp = self::walkStampOf($scans, $filesByScan);

        if (FactCache::isShared() && FactCache::repository()->get(self::walkStampKey()) === $stamp) {
            return false;
        }

        self::warmScoped($scans, $filesByScan, $onBatch);

        if (FactCache::isShared()) {
            FactCache::repository()->put(self::walkStampKey(), $stamp, self::WALK_STAMP_SECONDS);
        }

        return true;
    }

    /**
     * The stamp's key of this checkout: the main checkout, each worktree and each container keep their own.
     */
    private static function walkStampKey(): string
    {
        return self::WALK_STAMP_KEY.':'.FactCache::checkoutKey();
    }

    /**
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<list<string>>  $filesByScan
     * @return string
     */
    private static function walkStampOf(array $scans, array $filesByScan): string
    {
        $segments = array_map(self::identityOf(...), $scans);
        $files = array_unique(array_merge(...$filesByScan));

        sort($files);

        foreach ($files as $file) {
            $stat = @stat($file);

            $segments[] = $stat === false ? $file : "{$file}:{$stat['size']}:{$stat['mtime']}";
        }

        return FileFingerprint::combined($segments);
    }

    /**
     * Fills the fact cache with every scan's facts of its files, batch by batch, keeping none in memory; the walkers of
     * one walk run share the batches through an atomic counter, so each batch is judged once.
     *
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<list<string>>  $filesByScan  each scan's files, in the order of the scans
     * @param  (Closure(int, int): void)|null  $onBatch  told how far the batches taken reach, and the files in all
     */
    public static function warmScoped(array $scans, array $filesByScan, Closure|null $onBatch = null): void
    {
        $identities = array_map(self::identityOf(...), $scans);
        $scansByFile = self::scansByFile($filesByScan);
        $batches = array_chunk($scansByFile, self::FILES_PER_BATCH, true);
        $total = count($scansByFile);
        $taken = 0;

        while (($index = self::nextBatch($taken)) < count($batches)) {
            $taken++;
            $discarded = [];

            self::walkBatch($discarded, $scans, $identities, $batches[$index], true);

            if ($onBatch !== null) {
                $onBatch(min(($index + 1) * self::FILES_PER_BATCH, $total), $total);
            }
        }
    }

    /**
     * The place of the next batch to judge: the next of the walk run's shared counter, or, outside a walk run, the
     * next of this process's own.
     */
    private static function nextBatch(int $taken): int
    {
        $run = getenv('WALK_RUN');

        if ($run === false || $run === '' || ! FactCache::isShared()) {
            return $taken;
        }

        $next = (int) FactCache::repository()->increment(self::WALK_QUEUE_KEY.$run);

        return $next - 1;
    }

    /**
     * Reads and parses every file once, in this process alone, for the processes that start after it.
     *
     * @param  list<string>  $files
     * @return int how many files it parsed
     */
    public static function index(array $files): int
    {
        return ParsedTreeCache::index(array_combine($files, array_map(self::contentsOf(...), $files)));
    }

    /**
     * Whether the scan lacks the facts of most of these files, as after a change to its own code.
     *
     * @param  FileScan<mixed>  $scan
     * @param  list<string>  $files
     */
    public static function isStale(FileScan $scan, array $files): bool
    {
        return FactCache::countVersionsOf(self::identityOf($scan)) * 2 < count($files);
    }

    /**
     * @return int
     */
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
        $fingerprints = [];
        $checkoutPaths = [];
        $fileRead = microtime(true);

        foreach ($batch as $path => $indexes) {
            $code = self::contentsOf($path);

            $codes[$path] = $code;

            $checkoutPaths[$path] = FactCache::checkoutPathOf($path);

            foreach ($indexes as $index) {
                $fingerprint = self::fingerprintOf($scans[$index], $path, $code);

                $fingerprints[$identities[$index]][$checkoutPaths[$path]] = $fingerprint;
            }
        }

        WalkTimer::add('file reads', $fileRead);

        $factRead = microtime(true);
        $cached = FactCache::many($fingerprints);

        WalkTimer::add('fact cache reads', $factRead);

        $missing = self::missingOf($cached);

        if ($missing === []) {
            self::fillFrom($byScan, $identities, $batch, $checkoutPaths, $cached);

            return true;
        }

        $waiting = [];

        foreach ($batch as $path => $indexes) {
            if (! self::isMissingIn($cached, $identities, $indexes, $checkoutPaths[$path])) {
                self::fillFile($byScan, $identities, $indexes, $path, $checkoutPaths[$path], $cached);

                continue;
            }

            $fileFingerprint = self::fileFingerprintOf($path, $codes[$path]);

            // A rule reading facts of the file this process already makes them for goes on under the lock it holds.
            if (isset(self::$heldFiles[$fileFingerprint])) {
                self::makeFile(
                    $byScan,
                    $scans,
                    $identities,
                    $indexes,
                    $path,
                    $codes[$path],
                    $checkoutPaths[$path],
                    $fingerprints,
                    $cached,
                );

                continue;
            }

            // One worker of a checkout makes a file's facts at a time: the first takes the file's lock, the others wait
            // for its result.
            $lock = FactCache::lock('scan-file:'.$fileFingerprint, self::BATCH_LOCK_SECONDS);

            if (! $lock->get()) {
                $waiting[$path] = $lock;

                continue;
            }

            self::holdFile($fileFingerprint, $lock);

            try {
                self::makeFile(
                    $byScan,
                    $scans,
                    $identities,
                    $indexes,
                    $path,
                    $codes[$path],
                    $checkoutPaths[$path],
                    $fingerprints,
                    $cached,
                );
            } finally {
                unset(self::$heldFiles[$fileFingerprint]);

                $lock->release();
            }
        }

        if ($waiting !== [] && ! $isWaiting) {
            return false;
        }

        foreach ($waiting as $path => $lock) {
            $lock->block(self::BATCH_LOCK_SECONDS);

            $stored = FactCache::many($fingerprints);

            self::makeFile(
                $byScan,
                $scans,
                $identities,
                $batch[$path],
                $path,
                $codes[$path],
                $checkoutPaths[$path],
                $fingerprints,
                $stored,
            );

            $lock->release();
        }

        return true;
    }

    /**
     * Holds the file's lock, which a process that crashes lets go as it ends, so the next run never waits for it.
     */
    private static function holdFile(string $fileFingerprint, Lock $lock): void
    {
        static $isRegistered = false;

        self::$heldFiles[$fileFingerprint] = $lock;

        if ($isRegistered) {
            return;
        }

        $isRegistered = true;

        register_shutdown_function(static function (): void {
            foreach (self::$heldFiles as $held) {
                $held->release();
            }
        });
    }

    /**
     * Whether any of the file's scans has no stored facts of it.
     *
     * @param  array<string, array<string, list<mixed>|null>>  $cached
     * @param  list<string>  $identities
     * @param  list<int>  $indexes
     * @param  string  $checkoutPath
     * @return bool
     */
    private static function isMissingIn(array $cached, array $identities, array $indexes, string $checkoutPath): bool
    {
        foreach ($indexes as $index) {
            if (! is_array($cached[$identities[$index]][$checkoutPath] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Fills one file's facts from those read, every one of them found.
     *
     * @param  list<array<string, list<mixed>>>  $byScan
     * @param  list<string>  $identities
     * @param  list<int>  $indexes
     * @param  string  $path
     * @param  string  $checkoutPath
     * @param  array<string, array<string, list<mixed>|null>>  $cached
     *
     * @param-out list<array<string, list<mixed>>> $byScan
     */
    private static function fillFile(
        array &$byScan,
        array $identities,
        array $indexes,
        string $path,
        string $checkoutPath,
        array $cached,
    ): void {
        foreach ($indexes as $index) {
            /**
             * @var list<mixed> $facts
             */
            $facts = $cached[$identities[$index]][$checkoutPath];

            $byScan[$index][$path] = $facts;
        }
    }

    /**
     * Makes and stores the facts one file is missing, parsing it only when a scan has none stored, and fills the rest
     * from what is stored.
     *
     * @param  list<array<string, list<mixed>>>  $byScan
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<string>  $identities
     * @param  list<int>  $indexes
     * @param  string  $path
     * @param  string  $code
     * @param  string  $checkoutPath
     * @param  array<string, array<string, string>>  $fingerprints
     * @param  array<string, array<string, list<mixed>|null>>  $cached
     *
     * @param-out list<array<string, list<mixed>>> $byScan
     */
    private static function makeFile(
        array &$byScan,
        array $scans,
        array $identities,
        array $indexes,
        string $path,
        string $code,
        string $checkoutPath,
        array $fingerprints,
        array $cached,
    ): void {
        $file = null;
        $made = [];

        foreach ($indexes as $index) {
            $identity = $identities[$index];
            $facts = $cached[$identity][$checkoutPath] ?? null;

            if (! is_array($facts)) {
                $file ??= self::parsedFile($path, $code);
                $collected = microtime(true);

                ReadNote::begin();

                $facts = $scans[$index]->collect($file);
                $beside = self::fingerprintsBeside($path);

                WalkTimer::add('collect '.$scans[$index]::class, $collected);

                $made[$identity][$checkoutPath] = [$fingerprints[$identity][$checkoutPath], $facts, $beside];
            }

            $byScan[$index][$path] = $facts;
        }

        if ($made !== []) {
            $factWrite = microtime(true);

            FactCache::putMany($made);

            WalkTimer::add('fact cache writes', $factWrite);
        }
    }

    /**
     * Each scan's file whose facts are not stored, as "identity path" lines.
     *
     * @param  array<string, array<string, list<mixed>|null>>  $cached
     * @return list<string>
     */
    private static function missingOf(array $cached): array
    {
        $missing = [];

        foreach ($cached as $identity => $factsOfFiles) {
            foreach ($factsOfFiles as $path => $facts) {
                if ($facts === null) {
                    $missing[] = "{$identity} {$path}";
                }
            }
        }

        return $missing;
    }

    /**
     * Fills each scan's findings of a batch from the facts read, every one of them found.
     *
     * @param  list<array<string, list<mixed>>>  $byScan
     * @param  list<string>  $identities
     * @param  array<string, list<int>>  $batch
     * @param  array<string, string>  $checkoutPaths
     * @param  array<string, array<string, list<mixed>|null>>  $cached
     *
     * @param-out list<array<string, list<mixed>>> $byScan
     */
    private static function fillFrom(
        array &$byScan,
        array $identities,
        array $batch,
        array $checkoutPaths,
        array $cached,
    ): void {
        foreach ($batch as $path => $indexes) {
            foreach ($indexes as $index) {
                /**
                 * @var list<mixed> $facts
                 */
                $facts = $cached[$identities[$index]][$checkoutPaths[$path]];

                $byScan[$index][$path] = $facts;
            }
        }
    }

    /**
     * The fingerprint of what a scan's facts of the file rest on: the file's content, and the content of every other
     * file a dependent scan reads with it.
     *
     * @param  FileScan<mixed>  $scan
     * @param  string  $path
     * @param  string  $code
     * @return string
     */
    private static function fingerprintOf(FileScan $scan, string $path, string $code): string
    {
        if (! $scan instanceof DependentFileScan) {
            return self::fileFingerprintOf($path, $code);
        }

        $dependencies = array_values(array_filter($scan->dependenciesOf(), is_file(...)));
        $contents = array_map(self::contentsOf(...), $dependencies);
        $checkoutPaths = array_map(FactCache::checkoutPathOf(...), $dependencies);

        return FileFingerprint::combined([FactCache::checkoutPathOf($path), $code, ...$checkoutPaths, ...$contents]);
    }

    /**
     * The fingerprint of each file a scan read beside the one it judged, by its path from the checkout's folder.
     *
     * @param  string  $judged
     * @return array<string, string>
     */
    private static function fingerprintsBeside(string $judged): array
    {
        $paths = array_map(FactCache::checkoutPathOf(...), ReadNote::filesBeside($judged));

        return array_combine($paths, array_map(self::fingerprintAt(...), $paths));
    }

    /**
     * The fingerprint of a file by its path from the checkout's folder; empty for one that is not there.
     */
    public static function fingerprintAt(string $checkoutPath): string
    {
        $path = base_path($checkoutPath);

        if (isset(self::$fingerprints[$path])) {
            return self::$fingerprints[$path];
        }

        return is_file($path) ? self::fileFingerprintOf($path, self::contentsOf($path)) : '';
    }

    /**
     * The fingerprint of the file's path in its checkout and its content, which its tree is kept by too.
     */
    private static function fileFingerprintOf(string $path, string $code): string
    {
        return self::$fingerprints[$path] ??= FileFingerprint::ofFileCode($path, $code);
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
     * The scan's key with the version of its code and of the classes it names, so a changed scan never reads the facts of
     * its old self.
     *
     * @param  FileScan<mixed>  $scan
     * @return string
     */
    private static function identityOf(FileScan $scan): string
    {
        $memoKey = $scan::class."\0".$scan->key();

        return self::$identities[$memoKey] ??= self::versionedKeyOf($scan);
    }

    /**
     * @param  FileScan<mixed>  $scan
     * @return string
     */
    private static function versionedKeyOf(FileScan $scan): string
    {
        $file = self::codeFileOf($scan);
        $code = $file->map(FileFingerprint::ofFile(?))->getOrElse('');
        $named = $file->map(NamedCodeFinder::filesFrom(...))->getOrElse([]);
        $declared = $scan instanceof CodeDependentScan ? $scan->codeFiles() : [];
        $others = self::codeOf([...$declared, ...$named]);
        // A rule may read a class of a library, which changes only with this file.
        $libraries = self::fingerprintAt('composer.lock');
        $version = FileFingerprint::combined([$code, $others, $libraries]);

        return $scan->key().'@'.(substr($version, 0, 12) ?: 'none');
    }

    /**
     * One digest of the code of the files and patterns named, in a steady order.
     *
     * @param  list<string>  $files
     * @return string
     */
    private static function codeOf(array $files): string
    {
        $paths = [];

        foreach ($files as $file) {
            array_push($paths, ...(is_file($file) ? [$file] : (glob($file) ?: [])));
        }

        sort($paths);

        $digests = array_map(fn (string $path) => $path.':'.FileFingerprint::ofFile($path), $paths);

        if ($digests === []) {
            return '';
        }

        return FileFingerprint::combined($digests);
    }

    /**
     * @param  list<string>  $files
     * @return array<string, list<mixed>>
     */
    private static function emptyFindingsOf(array $files): array
    {
        return array_fill_keys($files, []);
    }

    /**
     * The file's content, read from disk the first time this process asks for it.
     */
    public static function contentsOf(string $file): string
    {
        return self::$codes[$file] ??= (string) file_get_contents($file);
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
