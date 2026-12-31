<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Enums;

use Domain\Chat\Enums\ChatTabSide;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ChatTabSide::class)]
final class ChatTabSideTest extends EngineTestCase
{
    public function test_each_side_closes_the_tabs_on_it_and_left_and_right_of_an_end_close_none(): void
    {
        $tabs = ['one', 'two', 'three'];

        $this->assertSame(['one', 'three'], ChatTabSide::Others->closedAmong($tabs, 'two'));
        $this->assertSame(['one'], ChatTabSide::Left->closedAmong($tabs, 'two'));
        $this->assertSame(['three'], ChatTabSide::Right->closedAmong($tabs, 'two'));
        $this->assertSame($tabs, ChatTabSide::All->closedAmong($tabs, 'two'));
        $this->assertSame([], ChatTabSide::Left->closedAmong($tabs, 'one'));
        $this->assertSame([], ChatTabSide::Right->closedAmong($tabs, 'three'));
    }
}
