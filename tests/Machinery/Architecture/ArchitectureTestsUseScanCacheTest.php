<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\CodeReadScan;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * An architecture test reads the project's code only through ScanCache and a FileScan, so a run parses each changed
 * file once and every unchanged file comes from the cache: it never parses, opens or lists files, or runs a program.
 */
final class ArchitectureTestsUseScanCacheTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/ArchitectureCodeReads';

    #[TimeLimit(seconds: 10, reason: 'It parses every file of tests/Architecture.')]
    public function test_every_architecture_test_reads_the_code_through_the_scan_cache(): void
    {
        $readsByFile = $this->readsIn(base_path('tests/Architecture'));

        $this->assertNoResults(array_filter($readsByFile));
    }

    public function test_a_parser_and_a_parse_or_tokenizing_per_file_are_listed_and_cheap_reads_are_not(): void
    {
        $reads = $this->readsIn(base_path(self::FIXTURE));

        $actual = $reads[base_path(self::FIXTURE.'/RawReadingTest.php')];
        $this->assertSame([
            ['line' => 17, 'read' => 'ParserFactory'],
            ['line' => 20, 'read' => 'token_get_all'],
            ['line' => 21, 'read' => 'ParsedFile'],
        ], $actual);
        $this->assertSame([], $reads[base_path(self::FIXTURE.'/CachedReadingTest.php')]);
    }

    /**
     * @return array<string, list<array{line: int, read: string}>>
     */
    private function readsIn(string $folder): array
    {
        return ArchitectureTester::findingsInFolders(CodeReadScan::class, [$folder]);
    }
}
