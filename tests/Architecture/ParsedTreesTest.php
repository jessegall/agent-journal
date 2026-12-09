<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ParserMakingScan;
use Tests\Support\ScanCache\ParsedTreeCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A run parses each PHP file once: ParsedTreeCache keeps every tree by its content for every scan, test, refactoring tool
 * and worker, and no other test or tool makes a parser of its own (users 29310, 29331, 29339).
 */
#[TimeLimit(seconds: 15, reason: 'Its scan reads every file of tests/, which a cold tree cache parses once.')]
final class ParsedTreesTest extends TestCase
{
    /**
     * The fixture of the read scan, which builds a parser to show what the scan finds.
     */
    private const string PARSER_FIXTURE = 'Fixtures/ArchitectureCodeReads/RawReadingTest.php';

    public function test_a_file_is_parsed_once_and_its_tree_read_after(): void
    {
        $code = "<?php\n\nfinal class ParsedOnce".bin2hex(random_bytes(6))." {}\n";
        $before = ParsedTreeCache::parseCount();

        $first = ParsedTreeCache::of('parsed-once.php', $code);
        $second = ParsedTreeCache::of('parsed-once.php', $code);

        $this->assertSame($before + 1, ParsedTreeCache::parseCount());
        $this->assertEquals($first, $second);
    }

    public function test_no_test_or_refactoring_tool_makes_a_parser_alone(): void
    {
        $folders = [base_path('tests'), base_path('tools/refactoring')];
        $byFile = ArchitectureTester::findingsInFolders(ParserMakingScan::class, $folders);
        $makings = array_merge([], ...array_values($byFile));
        $outside = array_values(array_filter(
            $makings,
            fn (string $making) => ! str_contains($making, 'ScanCache/ParsedTreeCache.php')
                && ! str_contains($making, self::PARSER_FIXTURE),
        ));

        $this->assertNoResults($outside, 'Read a tree through ParsedFile::fromPath instead of parsing it again.');
    }
}
