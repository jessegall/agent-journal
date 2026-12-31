<?php

declare(strict_types=1);

namespace Tests\Engine\AffectedTests;

use Tests\Fixtures\AffectedTests\DataSets\FarCases;
use Tests\Fixtures\AffectedTests\DataSets\NearCases;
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
     * What getrusage counts: the programs this process started and that have ended.
     */
    private const int ENDED_PROGRAMS = 1;

    public function test_every_set_of_data_counts_and_the_nearest_go_first(): void
    {
        $tests = ListedTests::nearestOf($this->selection(), 4);

        $this->assertSame(4, $tests->count);
        $this->assertSame(2, $tests->leftOut);

        $this->assertSame([
            NearCases::class.'::test_alone',
            NearCases::class.'::test_names with data set "chats/{inbox}, more (1)"',
            NearCases::class.'::test_names with data set "a.b"',
            NearCases::class.'::test_numbers with data set #0',
        ], $this->selectedBy($tests));
    }

    public function test_with_room_for_all_every_listed_test_runs(): void
    {
        $tests = ListedTests::nearestOf($this->selection(), 50);

        $this->assertSame(0, $tests->leftOut);
        $this->assertSame([6], array_values($tests->countsByFilter()));
        $this->assertCount(6, $this->selectedBy($tests));
    }

    public function test_a_file_of_the_frontend_is_taken_whole_or_left_out(): void
    {
        $short = new RankedTest('Short.test.ts', '', ['test 1', 'test 2'], 0, 1);
        $long = new RankedTest('Long.test.ts', '', ['test 1', 'test 2', 'test 3'], 1, 1);
        $far = new RankedTest('FarTest.php', FarCases::class, ['test_far'], 2, 1);

        $tests = ListedTests::nearestOf(AffectedTestSelection::nearestOf([$short, $long, $far], 50, 2), 4);

        $this->assertSame(['Short.test.ts'], $tests->frontendFiles);
        $this->assertSame([1], array_values($tests->countsByFilter()));
        $this->assertSame(3, $tests->count);
        $this->assertSame(3, $tests->leftOut);
    }

    public function test_the_list_starts_no_program(): void
    {
        $before = getrusage(self::ENDED_PROGRAMS);

        ListedTests::nearestOf($this->selection(), 50);

        $this->assertSame($before, getrusage(self::ENDED_PROGRAMS));
    }

    /**
     * Two test files, the nearest first.
     */
    private function selection(): AffectedTestSelection
    {
        $near = new RankedTest('NearTest.php', NearCases::class, ['test_alone', 'test_names', 'test_numbers'], 0, 2);
        $far = new RankedTest('FarTest.php', FarCases::class, ['test_far'], 1, 1);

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
            NearCases::class.'::test_alone',
            NearCases::class.'::test_names with data set "chats/{inbox}, more (1)"',
            NearCases::class.'::test_names with data set "a.b"',
            NearCases::class.'::test_names with data set "axb"',
            NearCases::class.'::test_numbers with data set #0',
            NearCases::class.'::test_numbers with data set #1',
            NearCases::class.'::test_numbers with data set #10',
            FarCases::class.'::test_far',
        ];

        return array_values(array_filter(
            $names,
            static fn (string $name): bool => array_any(
                array_keys($tests->countsByFilter()),
                static fn (string $filter): bool => preg_match("~{$filter}~", $name) === 1,
            ),
        ));
    }
}
