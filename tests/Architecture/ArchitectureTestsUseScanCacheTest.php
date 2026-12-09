<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\CodeReadScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * An architecture test, check or refactoring tool reads the project's code only through the file walker, ScanCache,
 * and a FileScan on the shared trees, so a run parses each changed file once and every unchanged file comes from the
 * cache: it never lists files, reflects, builds a parser or traverser, searches code as text or writes PHP from a
 * template. Only the walker and its shared trees do that.
 */
final class ArchitectureTestsUseScanCacheTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/ArchitectureCodeReads';

    /**
     * The folders of the architecture tests, their checks and the refactoring tools.
     */
    private const array CHECK_FOLDERS = ['tests/Architecture', 'tests/Support/ScanCache', 'tools/refactoring'];

    /**
     * The walker and its shared trees: the one place that lists the files and parses them.
     */
    private const array WALKER_FILES = [
        'tests/Support/ScanCache/ScanCache.php',
        'tests/Support/ScanCache/DomainFileReader.php',
        'tests/Support/ScanCache/ParsedTreeCache.php',
    ];

    #[TimeLimit(seconds: 20, reason: 'It parses every file of tests/Architecture, the scan cache and the tools.')]
    public function test_every_check_and_tool_reads_the_code_through_the_walker(): void
    {
        $folders = array_map(base_path(...), self::CHECK_FOLDERS);
        $walkerFiles = array_flip(array_map(base_path(...), self::WALKER_FILES));
        $readsByFile = array_diff_key($this->readsIn(...$folders), $walkerFiles);

        $this->assertNoResults(array_filter($readsByFile));
    }

    public function test_a_parser_and_a_parse_or_tokenizing_per_file_are_listed_and_cheap_reads_are_not(): void
    {
        $reads = $this->readsIn(base_path(self::FIXTURE));

        $this->assertSame([
            ['line' => 17, 'read' => 'ParserFactory'],
            ['line' => 20, 'read' => 'token_get_all'],
            ['line' => 21, 'read' => 'ParsedFile'],
        ], $reads[base_path(self::FIXTURE.'/RawReadingTest.php')]);
        $this->assertSame([], $reads[base_path(self::FIXTURE.'/CachedReadingTest.php')]);
    }

    public function test_a_listing_a_reflection_a_traverser_a_search_of_code_and_a_php_template_are_listed(): void
    {
        $reads = $this->readsIn(base_path(self::FIXTURE));

        $this->assertSame([
            ['line' => 19, 'read' => CodeReadScan::PHP_TEMPLATE],
            ['line' => 31, 'read' => 'glob'],
            ['line' => 32, 'read' => 'File'],
            ['line' => 33, 'read' => 'ReflectionClass'],
            ['line' => 34, 'read' => 'Reflector'],
            ['line' => 35, 'read' => 'NodeTraverser'],
            ['line' => 36, 'read' => 'preg_match'],
            ['line' => 37, 'read' => 'str_contains'],
        ], $reads[base_path(self::FIXTURE.'/TextReadingTest.php')]);
    }

    /**
     * @return array<string, list<array{line: int, read: string}>>
     */
    private function readsIn(string ...$folders): array
    {
        return ScanCache::findingsInFolders(new CodeReadScan(), array_values($folders));
    }
}
