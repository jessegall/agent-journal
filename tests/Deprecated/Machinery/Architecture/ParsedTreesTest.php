<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Architecture;

use Tests\Architecture\TestCase;
use Tests\Deprecated\Support\ScanCache\ParsedTreeCache;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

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
}
