<?php

declare(strict_types=1);

namespace Tests\Engine\Overview;

use App\Engine\Overview\Dto\OverviewList;
use App\Engine\Overview\Enums\ShorteningTurn;
use Tests\Support\Attributes\EngineTest;
use Tests\Support\EngineTestCase;

#[EngineTest(OverviewList::class)]
final class OverviewListTest extends EngineTestCase
{
    public function test_it_loses_its_last_lines_until_it_is_short_enough_and_counts_them(): void
    {
        $list = self::listOf(['One', 'Two', 'Three', str_repeat('a', 500), str_repeat('b', 500)], leftOutCount: 2);
        $shorter = $list->shortenedBy(700);

        $this->assertSame(['One', 'Two', 'Three'], $shorter->lines);
        $this->assertSame(4, $shorter->leftOutCount);
        $this->assertLessThanOrEqual($list->bytes() - 700, $shorter->bytes());
        $this->assertSame(
            ['One', 'Two', 'Three', trans_choice('notes.overview.left_out', 4)],
            explode("\n", $shorter->text()),
        );
    }

    public function test_the_lines_that_always_stay_are_never_taken_off(): void
    {
        $shorter = self::listOf(['One', 'Two', 'Three'], leftOutCount: 0)->shortenedBy(10_000);

        $this->assertSame(['One', 'Two'], $shorter->lines);
        $this->assertSame(1, $shorter->leftOutCount);
    }

    public function test_it_stays_as_it_is_when_nothing_has_to_go(): void
    {
        $list = self::listOf(['One', 'Two', 'Three'], leftOutCount: 0);

        $this->assertSame("One\nTwo\nThree", $list->shortenedBy(0)->text());
        $this->assertSame("One\nTwo\nThree", $list->shortenedBy(-500)->text());
    }

    /**
     * A list that keeps two lines.
     *
     * @param  list<string>  $lines
     * @param  int  $leftOutCount
     * @return OverviewList
     */
    private static function listOf(array $lines, int $leftOutCount): OverviewList
    {
        return new OverviewList(
            lines: $lines,
            turn: ShorteningTurn::First,
            keptCount: 2,
            leftOutCount: $leftOutCount,
            leftOutText: 'notes.overview.left_out',
        );
    }
}
