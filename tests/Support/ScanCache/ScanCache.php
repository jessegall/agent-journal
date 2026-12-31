<?php

declare(strict_types=1);

namespace Tests\Support\ScanCache;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Composer\Autoload\ClassLoader;
use PhpParser\Node;
use Tests\Support\ScanCache\Exceptions\RuleDoesTooMuchWork;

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
     * The most nodes a rule may be handed or judge for each node of a file: enough to look at the whole file once and at
     * parts of it again.
     */
    private const int MOST_NODES_EACH = 2;

    /**
     * The nodes any rule may be handed for a file, however small the file is.
     */
    private const int FREE_NODES = 500;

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
     * Each file the scans of this process had to parse, once for each time.
     *
     * @var list<string>
     */
    private static array $parsedPaths = [];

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
     * The fingerprints of the files this process holds the lock of while it makes their facts.
     *
     * @var array<string, true>
     */
    private static array $heldFiles = [];

    /**
     * The facts made and not stored yet, by scan identity and then by the file's checkout path.
     *
     * @var array<string, array<string, array{string, list<mixed>}>>
     */
    private static array $pending = [];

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
     * Fills the fact cache with every scan's facts of its files, batch by batch, keeping none in memory.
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

        foreach ($batches as $index => $batch) {
            $discarded = [];

            self::walkBatch($discarded, $scans, $identities, $batch, true);

            if ($onBatch !== null) {
                $onBatch(min(($index + 1) * self::FILES_PER_BATCH, $total), $total);
            }
        }
    }

    /**
     * How many files the scans of this process had to parse, for the test that proves unchanged files are skipped.
     *
     * @return int
     */
    public static function parsedFiles(): int
    {
        return count(self::$parsedPaths);
    }

    /**
     * The files the scans of this process had to parse, a file once for each time.
     *
     * @return list<string>
     */
    public static function parsedPaths(): array
    {
        return self::$parsedPaths;
    }

    /**
     * Every file this process read the content of for a scan or a rule.
     *
     * @return list<string>
     */
    public static function openedPaths(): array
    {
        return array_keys(self::$codes);
    }

    /**
     * Each file the scans of this process read, with its fingerprint.
     *
     * @return array<string, string>
     */
    public static function readFiles(): array
    {
        return self::$fingerprints;
    }

    /**
     * Fills each scan's findings of a batch of files: every key is looked up at once, and the files whose facts are
     * missing are locked, judged and stored together.
     *
     * @param  list<array<string, list<mixed>>>  $byScan
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<string>  $identities
     * @param  array<string, list<int>>  $batch  each file's scans, by their place in the list of scans
     * @param  bool  $isWaiting  whether to wait for a worker judging the same files, rather than pass the batch over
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
        // A walk inside a rule's collect reads what the walk around it has made.
        self::storePending();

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

        if (self::missingOf($cached) === []) {
            self::fillFrom($byScan, $identities, $batch, $checkoutPaths, $cached);

            return true;
        }

        $unmade = [];

        foreach ($batch as $path => $indexes) {
            if (self::isMissingIn($cached, $identities, $indexes, $checkoutPaths[$path])) {
                $unmade[self::fileFingerprintOf($path, $codes[$path])] = $path;
            } else {
                self::fillFile($byScan, $identities, $indexes, $path, $checkoutPaths[$path], $cached);
            }
        }

        // One worker of a checkout makes a file's facts at a time: it takes the files' locks, the others wait for
        // what it stores.
        while ($unmade !== []) {
            $held = array_intersect_key($unmade, self::$heldFiles);
            $free = array_keys(array_diff_key($unmade, self::$heldFiles));
            $taken = FactCache::takeLocks(array_map(self::lockNameOf(...), $free), self::BATCH_LOCK_SECONDS);
            $takenFiles = array_values(array_intersect_key($free, $taken));
            $making = $held + array_intersect_key($unmade, array_flip($takenFiles));

            if ($making !== []) {
                self::makeHolding(
                    $byScan,
                    $scans,
                    $identities,
                    $batch,
                    $making,
                    $takenFiles,
                    $codes,
                    $checkoutPaths,
                    $fingerprints,
                );
            }

            $unmade = array_diff_key($unmade, $making);

            if ($unmade === []) {
                break;
            }

            if (! $isWaiting) {
                return false;
            }

            // A walk inside a rule's collect holds locks, and waiting with them could wait for a worker that waits
            // for this one: it makes these files too.
            if (self::$heldFiles !== []) {
                self::makeHolding(
                    $byScan,
                    $scans,
                    $identities,
                    $batch,
                    $unmade,
                    [],
                    $codes,
                    $checkoutPaths,
                    $fingerprints,
                );

                break;
            }

            self::waitFor((string) array_key_first($unmade));
        }

        return true;
    }

    /**
     * Makes and stores the facts of these files under the locks taken for them, and lets those locks go.
     *
     * @param  list<array<string, list<mixed>>>  $byScan
     * @param  list<FileScan<mixed>>  $scans
     * @param  list<string>  $identities
     * @param  array<string, list<int>>  $batch
     * @param  array<string, string>  $making  the path of each file to make, by its fingerprint
     * @param  list<string>  $taken  the fingerprints of the files whose locks were just taken
     * @param  array<string, string>  $codes
     * @param  array<string, string>  $checkoutPaths
     * @param  array<string, array<string, string>>  $fingerprints
     *
     * @param-out list<array<string, list<mixed>>> $byScan
     */
    private static function makeHolding(
        array &$byScan,
        array $scans,
        array $identities,
        array $batch,
        array $making,
        array $taken,
        array $codes,
        array $checkoutPaths,
        array $fingerprints,
    ): void {
        self::holdFiles($taken);

        try {
            $wanted = array_fill_keys(array_intersect_key($checkoutPaths, array_flip($making)), true);
            $ofScans = array_map(
                static fn (array $ofScan): array => array_intersect_key($ofScan, $wanted),
                $fingerprints,
            );

            // Another worker may have stored some of them since they were looked up.
            $stored = FactCache::many(array_filter($ofScans));

            foreach ($making as $path) {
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
            }
        } finally {
            self::storePending();
            self::letGo($taken);
        }
    }

    /**
     * Waits until the worker that holds the file's lock lets it go.
     */
    private static function waitFor(string $fileFingerprint): void
    {
        $lock = FactCache::lock(self::lockNameOf($fileFingerprint), self::BATCH_LOCK_SECONDS);

        $lock->block(self::BATCH_LOCK_SECONDS);
        $lock->release();
    }

    /**
     * The name of the lock of a file.
     */
    private static function lockNameOf(string $fileFingerprint): string
    {
        return 'scan-file:'.$fileFingerprint;
    }

    /**
     * Holds the files' locks, which a process that crashes lets go as it ends, so the next run never waits for them.
     *
     * @param  list<string>  $fileFingerprints
     */
    private static function holdFiles(array $fileFingerprints): void
    {
        static $isRegistered = false;

        self::$heldFiles += array_fill_keys($fileFingerprints, true);

        if ($isRegistered) {
            return;
        }

        $isRegistered = true;

        register_shutdown_function(static function (): void {
            self::letGo(array_keys(self::$heldFiles));
        });
    }

    /**
     * @param  list<string>  $fileFingerprints
     */
    private static function letGo(array $fileFingerprints): void
    {
        FactCache::releaseLocks(array_map(self::lockNameOf(...), $fileFingerprints));

        self::$heldFiles = array_diff_key(self::$heldFiles, array_flip($fileFingerprints));
    }

    /**
     * Stores the facts made since the last time, all in one request.
     */
    private static function storePending(): void
    {
        if (self::$pending === []) {
            return;
        }

        $made = self::$pending;
        self::$pending = [];
        $factWrite = microtime(true);

        FactCache::putMany($made);

        WalkTimer::add('fact cache writes', $factWrite);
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
     * Makes the facts one file is missing, to be stored with the rest of its batch, parsing it only when a scan has
     * none stored, and fills the rest from what is stored.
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

        foreach ($indexes as $index) {
            $identity = $identities[$index];
            $facts = $cached[$identity][$checkoutPath] ?? null;

            if (! is_array($facts)) {
                $file ??= self::parsedFile($path, $code);
                $collected = microtime(true);
                $shared = WalkTimer::sharedSeconds();
                $handed = NodeIndex::handed();
                $facts = $scans[$index]->collect($file);

                self::assertModestWork($scans[$index], $file, NodeIndex::handed() - $handed);

                // The tree and its index count apart, not to the rule that happened to ask first.
                WalkTimer::add('collect '.$scans[$index]::class, $collected + WalkTimer::sharedSeconds() - $shared);

                self::$pending[$identity][$checkoutPath] = [$fingerprints[$identity][$checkoutPath], $facts];
            }

            $byScan[$index][$path] = $facts;
        }
    }

    /**
     * Refuses a rule that looks at far more nodes than the file it judges has, such as one that walks the whole tree
     * again for each of its parts.
     *
     * @param  FileScan<mixed>  $scan
     */
    private static function assertModestWork(FileScan $scan, ParsedFile $file, int $handed): void
    {
        // The size of a file's tree is asked only of one that could be too much.
        if ($handed <= self::FREE_NODES) {
            return;
        }

        $size = NodeIndex::uncounted(static fn (): int => count(NodeIndex::findInstanceOf($file->statements, Node::class)));

        if ($handed > self::FREE_NODES + self::MOST_NODES_EACH * $size) {
            throw RuleDoesTooMuchWork::on($scan::class, $file->path, $handed, $size);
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
    public static function identityOf(FileScan $scan): string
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
        $version = $others === '' ? $code : FileFingerprint::combined([$code, $others]);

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
     * The code already read for a file, when it is still held.
     *
     * @param  string  $file
     * @return Option<string>
     */
    public static function cachedCode(string $file): Option
    {
        if (isset(self::$codes[$file])) {
            return new Some(self::$codes[$file]);
        }

        return new None();
    }

    /**
     * The file a scan judges, counted once however many scans judge it.
     */
    private static function parsedFile(string $path, string $code): ParsedFile
    {
        self::$parsedPaths[] = $path;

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
