<?php

declare(strict_types=1);

namespace Tests\Architecture;

/**
 * tools/refactoring/test-overlap.php lists tests that rest on near-identical facts and tests a command test already
 * covers, each with its score, so a removal is a calculated choice.
 */
final class TestOverlapTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/TestOverlap';

    public function test_two_tests_on_the_same_facts_overlap_and_a_test_inside_a_command_test_is_covered(): void
    {
        $lines = array_map(fn (string $line) => explode("\t", $line), $this->overlapLines());

        $this->assertSame([
            ['overlap', '1.00', 'test_a_stacked_book_is_on_the_bookcase', 'test_a_stacked_book_is_the_only_one'],
            [
                'covered',
                '0.67',
                'test_a_lent_book_leaves_the_bookcase',
                'test_lending_takes_the_book_off_the_bookcase_and_records_the_loan',
            ],
        ], array_map(fn (array $line) => [$line[0], $line[1], self::method($line[2]), self::method($line[3])], $lines));
    }

    /**
     * @return list<string>
     */
    private function overlapLines(): array
    {
        $testsByFile = self::toolFindings('test-overlap.php', 'testFactsIn', [self::FIXTURE]);
        $tests = [];

        foreach ($testsByFile as $path => $fileTests) {
            foreach ($fileTests as [$method, $facts]) {
                $tests["{$path}::{$method}"] = $facts;
            }
        }

        return overlapLines($tests, OVERLAP_THRESHOLD);
    }

    private static function method(string $test): string
    {
        return substr($test, strrpos($test, '::') + 2);
    }
}
