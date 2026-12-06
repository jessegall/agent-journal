<?php

declare(strict_types=1);

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<string>
 */
final readonly class DeadCodeTextScan implements FileScan
{
    public const string READING_GUIDE = '.ai/guidelines/reading-records.md';

    public function key(): string
    {
        return 'dead-code-text-'.sha1_file(__FILE__);
    }

    public function resultsIn(ParsedFile $file): array
    {
        preg_match_all('/\b[a-z][a-z0-9_-]*(?::|\.)[a-z][a-z0-9_.:-]*/i', $file->code, $found);

        preg_match_all("/\\bconfig\\(\\s*['\"]([a-z][a-z0-9_.-]*)['\"]/", $file->code, $config);
        preg_match_all("/\\b(?:route|to_route)\\(\\s*['\"]([a-z][a-z0-9_.-]*)['\"]/", $file->code, $routes);

        $types = [];

        if (str_ends_with($file->path, '/'.self::READING_GUIDE)) {
            preg_match_all('/`([A-Z][A-Za-z0-9]+)`/', $file->code, $quoted);
            $types = $quoted[1];
        }

        return array_values(array_unique([...$found[0], ...$config[1], ...$routes[1], ...$types]));
    }
}
