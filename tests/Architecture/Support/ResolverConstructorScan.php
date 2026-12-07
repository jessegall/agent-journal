<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Whether a file's constructor is written as ResolverConstructorFormat writes it: one finding for a file the
 * format would change.
 *
 * @implements FileScan<string>
 */
final readonly class ResolverConstructorScan implements FileScan
{
    public const string FINDING = 'the constructor is not formatted';

    public function key(): string
    {
        $format = sha1_file(__DIR__.'/ResolverConstructorFormat.php');
        $layout = sha1_file(__DIR__.'/BoundIdScopeLayout.php');

        return "resolver-constructors-{$format}-{$layout}";
    }

    public function resultsIn(ParsedFile $file): array
    {
        return ResolverConstructorFormat::formatted($file) === $file->code ? [] : [self::FINDING];
    }
}
