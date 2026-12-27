<?php

declare(strict_types=1);

namespace Tests\Http\Filters;

use App\Http\Filters\ListFilterGroup;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ListFilterGroup::class)]
final class ListFilterGroupTest extends EngineTestCase
{
    public function test_a_long_group_gets_a_list_of_its_own_with_a_search_and_a_short_one_stands_in_the_menu(): void
    {
        $this->assertTrue(self::groupOf(9)->searchField()->isDefined());
        $this->assertTrue(self::groupOf(8)->searchField()->isEmpty());
    }

    /**
     * A group with that many choices, which asks for no search itself.
     */
    private static function groupOf(int $count): ListFilterGroup
    {
        $names = array_map(strval(...), range(1, $count));

        return new ListFilterGroup('holder', 'Assignee', array_combine($names, $names), static function (): void {});
    }
}
