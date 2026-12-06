<?php

declare(strict_types=1);

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<string>
 */
final readonly class DeadCodeTextScan implements FileScan
{
    public function key(): string
    {
        return 'dead-code-text';
    }

    public function resultsIn(ParsedFile $file): array
    {
        preg_match_all('/\b[a-z][a-z0-9_-]*(?::|\.)[a-z][a-z0-9_.:-]*/i', $file->code, $found);

        preg_match_all("/\\bconfig\\(\\s*['\"]([a-z][a-z0-9_.-]*)['\"]/", $file->code, $config);

        return array_values(array_unique([...$found[0], ...$config[1]]));
    }
}
