<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/** @implements FileScan<string> */
final readonly class FrontendGlobScan implements FileScan
{
    public function key(): string
    {
        return 'frontend-import-glob';
    }

    public function resultsIn(ParsedFile $file): array
    {
        preg_match_all('/\bimport\.meta\.glob(?:<[^\n(]+>)?\(\s*([\'"])([^\'"\n]+)\1/', $file->code, $found);

        return array_values(array_unique($found[2]));
    }
}
