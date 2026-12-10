<?php

declare(strict_types=1);

namespace Tests\Fixtures\ArchitectureCodeReads;

use PhpParser\ParserFactory;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * An architecture test that parses the project's code itself in every way the scan finds.
 */
final class RawReadingTest
{
    public function test_reads_the_code_itself(): void
    {
        $parser = new ParserFactory()->createForNewestSupportedVersion();

        foreach (['app/Tasks/Models/Task.php'] as $path) {
            $tokens = token_get_all((string) file_get_contents($path));
            $parsed = ParsedFile::fromPath($path);
        }
    }
}
