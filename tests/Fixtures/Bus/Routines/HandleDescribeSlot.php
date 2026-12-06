<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;

final readonly class HandleDescribeSlot
{
    public function __construct(private SlotFixture $fixture) {}

    public function perform(DescribeSlot $action, ActionIdentity $identity): ActionResult
    {
        $this->fixture->recordDescription($identity);

        return ActionResult::returned($action->available ? 'available' : 'occupied');
    }
}
