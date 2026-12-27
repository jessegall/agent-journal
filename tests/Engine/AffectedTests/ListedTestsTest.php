<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Tests\Support\AffectedTests\AffectedTestSelection;
use Tests\Support\AffectedTests\ListedTests;
use Tests\Support\AffectedTests\RankedTest;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An affected run takes at most so many tests, however many files or sets of data they have.
 */
#[TestSubject(ListedTests::class)]
final class ListedTestsTest extends EngineTestCase
{
    /**
     * What PHPUnit prints for a method that runs once, and for two that run with sets of data.
     */
    private const string LISTING = <<<'TEXT'
        PHPUnit by Sebastian Bergmann and contributors.

        Available tests:
         - Tests\Far\FarTest::test_far
         - Tests\Near\NearTest::test_alone
         - Tests\Near\NearTest::test_names"chats/{inbox}, more (1)"
         - Tests\Near\NearTest::test_names"a.b"
         - Tests\Near\NearTest::test_numbers#0
         - Tests\Near\NearTest::test_numbers#10
        TEXT;

    public function test_every_set_of_data_counts_and_the_nearest_go_first(): void
    {
        $tests = ListedTests::nearestOf($this->selection(), self::LISTING, 4);

        $this->assertSame(4, $tests->count());
        $this->assertSame(2, $tests->leftOut);

        $this->assertSame([
            'Tests\Near\NearTest::test_alone',
            'Tests\Near\NearTest::test_names with data set "chats/{inbox}, more (1)"',
            'Tests\Near\NearTest::test_names with data set "a.b"',
            'Tests\Near\NearTest::test_numbers with data set #0',
        ], $this->selectedBy($tests));
    }

    public function test_with_room_for_all_every_listed_test_runs(): void
    {
        $tests = ListedTests::nearestOf($this->selection(), self::LISTING, 50);

        $this->assertSame(0, $tests->leftOut);
        $this->assertCount(6, $this->selectedBy($tests));
    }

    /**
     * Two test files, the nearest first.
     */
    private function selection(): AffectedTestSelection
    {
        $near = new RankedTest('NearTest.php', 'Tests\Near\NearTest', ['test_alone', 'test_names', 'test_numbers'], 0, 2);
        $far = new RankedTest('FarTest.php', 'Tests\Far\FarTest', ['test_far'], 1, 1);

        return AffectedTestSelection::nearestOf([$near, $far], 50, 1);
    }

    /**
     * The names PHPUnit gives the tests that the filters let through.
     *
     * @return list<string>
     */
    private function selectedBy(ListedTests $tests): array
    {
        $names = [
            'Tests\Near\NearTest::test_alone',
            'Tests\Near\NearTest::test_names with data set "chats/{inbox}, more (1)"',
            'Tests\Near\NearTest::test_names with data set "a.b"',
            'Tests\Near\NearTest::test_names with data set "axb"',
            'Tests\Near\NearTest::test_numbers with data set #0',
            'Tests\Near\NearTest::test_numbers with data set #10',
            'Tests\Far\FarTest::test_far',
        ];

        return array_values(array_filter(
            $names,
            static fn (string $name): bool => array_any(
                $tests->filters(),
                static fn (string $filter): bool => preg_match("~{$filter}~", $name) === 1,
            ),
        ));
    }
}
