<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Override;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Runs the name, docblock and string scans over one file and finds nothing: a file they cannot read stops the run. Its
 * key follows the three scans' code, so a changed scan reads every file again.
 *
 * @implements FileScan<never>
 */
final readonly class ScanSmokeRun implements FileScan
{
    /**
     * The scans the run proves.
     */
    private const array SCANS = [
        NameScan::class,
        DocblockScan::class,
        StringScan::class,
    ];

    public function __construct(private ProjectRootList $roots) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        $versions = array_map(self::versionOf(...), self::SCANS);

        return 'scan-smoke-'.substr(sha1(implode('', $versions)), 0, 12);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        NameScan::of($file);

        $file->docblockNames();

        StringScan::of($file, $this->roots);

        return [];
    }

    /**
     * @param  class-string  $scan
     * @return string
     */
    private static function versionOf(string $scan): string
    {
        $file = ParsedFile::reflectionOf($scan)->fileName()->get();

        return (string) sha1_file($file);
    }
}
