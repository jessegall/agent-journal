<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\ScanCache\ScanCache;

/**
 * Every name a file refers to in its code, its docblocks and its strings; strings are read against the project's
 * namespaces, so those are part of the key.
 *
 * @implements FileScan<NameUse>
 */
final readonly class NamesUsedAnywhere implements FileScan
{
    public function __construct(private ProjectRootList $roots) {}

    /**
     * Every name the files use, read through ScanCache.
     *
     * @param  list<string>  $files
     * @return list<NameUse>
     */
    public static function usesIn(array $files, ProjectRootList $roots): array
    {
        return ScanCache::findings(new self($roots), $files);
    }

    public function key(): string
    {
        return 'names-used-anywhere-4-'.sha1(serialize($this->roots->namespaces));
    }

    public function resultsIn(ParsedFile $file): array
    {
        return [...NameScan::of($file), ...DocblockScan::of($file), ...StringScan::of($file, $this->roots)];
    }
}
