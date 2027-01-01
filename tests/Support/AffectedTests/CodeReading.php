<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use App\Engine\Options\None;
use App\Engine\Options\Option;

use Tests\Support\ScanCache\CountedRedisConnection;
use Tests\Support\ScanCache\FactCache;
use Tests\Support\ScanCache\ScanCache;

/**
 * Follows how a check reads the code. The store keeps, for each copy of the project, which versions of files its last
 * check read, so a file that is parsed a second time without a change is found.
 *
 * @phpstan-type ReadVersions array{scan: string, files: string}
 */
final readonly class CodeReading
{
    /**
     * The start of the key of what the last check of a copy read.
     */
    private const string KEY_PREFIX = 'affected-read:';

    /**
     * How long that is kept: as long as the facts themselves.
     */
    private const int KEEP_SECONDS = 24 * 3600;

    /**
     * The length of the part of a fingerprint that is kept, in which no two versions of files are the same.
     */
    private const int LENGTH = 16;

    /**
     * @param  string  $scan  the scan with the version of its code
     * @param  int  $kept  the versions of files it has facts of
     * @param  ReadVersions|null  $before  what the last check of this copy read
     * @param  Option<string>  $extension  the folder of the extension it checks, none for the journal
     */
    private function __construct(
        private string $scan,
        private int $kept,
        private array|null $before,
        private Option $extension,
    ) {}

    /**
     * Looks what the store holds, before the check reads any code.
     *
     * @param  CodeScan  $scan
     * @param  Option<string>  $extension  the folder of the extension it checks, none for the journal
     * @return self
     */
    public static function begin(CodeScan $scan, Option $extension = new None()): self
    {
        $identity = ScanCache::identityOf($scan);
        $before = FactCache::repository()->get(self::keyOf($extension));

        return new self($identity, FactCache::countVersionsOf($identity), is_array($before) ? $before : null, $extension);
    }

    /**
     * What the check did, once it read the code; the next check of this copy is held against it.
     *
     * @param  int  $programs  the programs it started beside Git
     * @return CheckWork
     */
    public function end(int $programs): CheckWork
    {
        $versions = array_map(self::shortened(...), ScanCache::readFiles());
        $parsed = ScanCache::parsedPaths();
        $before = $this->before === null ? [] : array_flip(str_split($this->before['files'], self::LENGTH));
        $again = array_filter($parsed, static fn (string $path): bool => isset($before[$versions[$path]]));

        FactCache::repository()->put(self::keyOf($this->extension), [
            'scan' => $this->scan,
            'files' => implode('', $versions),
        ], self::KEEP_SECONDS);

        return new CheckWork(
            read: count($versions),
            parsed: count($parsed),
            parsedAgain: count($again),
            kept: $this->kept,
            requests: CountedRedisConnection::requestCount(),
            programs: $programs,
            coldReason: $this->coldReasonFor(count($versions)),
            isWholeTree: $this->extension->isEmpty(),
        );
    }

    /**
     * Why the store could not hold the facts of so many files, blank when it could.
     */
    private function coldReasonFor(int $read): string
    {
        return match (true) {
            ! FactCache::isShared() => 'no store is named, or it does not answer',
            $this->kept * 2 >= $read => '',
            $this->before !== null && $this->before['scan'] !== $this->scan => 'the scan or the parser has another version',
            $this->kept === 0 => 'the store was empty for this version of the scan',
            default => "the store held only {$this->kept} versions of files",
        };
    }

    /**
     * The key of what this copy of the project checked: the journal, or the extension in the folder.
     *
     * @param  Option<string>  $extension
     * @return string
     */
    private static function keyOf(Option $extension): string
    {
        return self::KEY_PREFIX.FactCache::checkoutKey().$extension->map(static fn (string $folder): string => ":{$folder}")->getOrElse('');
    }

    private static function shortened(string $fingerprint): string
    {
        return substr($fingerprint, 0, self::LENGTH);
    }
}
