<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Whether a file's handler constructor is written as HandlerConstructorFormat writes it: one finding for a file the
 * format would change.
 *
 * @implements FileScan<string>
 */
final readonly class HandlerConstructorScan implements FileScan
{
    public const string FINDING = 'the constructor is not formatted';

    public function key(): string
    {
        return 'handler-constructors-1';
    }

    public function resultsIn(ParsedFile $file): array
    {
        return HandlerConstructorFormat::formatted($file) === $file->code ? [] : [self::FINDING];
    }
}
