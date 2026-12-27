<?php

declare(strict_types=1);

namespace Tests\Engine\Overview;

use App\Engine\Overview\ShortList;
use Illuminate\Support\Collection;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShortList::class)]
final class ShortListTest extends EngineTestCase
{
    private const string LEFT_OUT = 'core.overview.processes_left_out';

    public function test_a_list_at_its_limit_stands_whole_and_one_over_it_counts_one(): void
    {
        $this->assertSame(['1', '2', '3'], self::linesOf(3));
        $this->assertSame(['1', '2', '3', trans_choice(self::LEFT_OUT, 1)], self::linesOf(4));
        $this->assertSame(['1', '2', '3', trans_choice(self::LEFT_OUT, 5)], self::linesOf(8));
    }

    /**
     * The lines of so many records, of which three are shown.
     *
     * @param  int  $count
     * @return list<string>
     */
    private static function linesOf(int $count): array
    {
        $records = new Collection(range(1, $count));

        return ShortList::ofRecords($records, strval(...), self::LEFT_OUT, limit: 3);
    }
}
