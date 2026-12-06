<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<string>
 */
final readonly class FrontendImportScan implements FileScan
{
    public function key(): string
    {
        return 'frontend-imports-'.sha1(FrontendLayout::IMPORT);
    }

    public function resultsIn(ParsedFile $file): array
    {
        preg_match_all(FrontendLayout::IMPORT, $file->code, $found);

        return array_values(array_unique($found[2]));
    }
}
