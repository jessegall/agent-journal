<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Override;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The words a non-PHP file (a guideline, a script, a Vue or TypeScript file, a manifest) holds that a class, a route
 * or a config key may be named by: the one reader of such files for the dead code check.
 *
 * @implements FileScan<string>
 */
final readonly class DeadCodeTextScan implements FileScan
{
    /**
     * The reading guide.
     */
    public const string READING_GUIDE = '.ai/guidelines/reading-records.md';

    #[Override]
    public function key(): string
    {
        return 'dead-code-text-'.sha1_file(__FILE__);
    }

    #[Override]
    public function collect(ParsedFile $file): array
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
