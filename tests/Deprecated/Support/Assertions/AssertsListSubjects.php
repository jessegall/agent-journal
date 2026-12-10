<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Assertions;

use App\Http\Contracts\ListSubjectFact;
use App\Http\Dtos\ListSubject;
use App\Http\Enums\PageData;

/**
 * Asserts that a fact names exactly the lists it changes, in order, and no other.
 */
trait AssertsListSubjects
{
    protected function assertChangesOnlyLists(ListSubjectFact $fact, PageData ...$lists): void
    {
        $subjects = iterator_to_array($fact->listSubjects(), false);
        $names = array_map(static fn (ListSubject $subject): string => $subject->eventName(), $subjects);
        $expected = array_map(static fn (PageData $list): string => $list->eventName(), $lists);

        $this->assertSame($expected, $names);
    }
}
