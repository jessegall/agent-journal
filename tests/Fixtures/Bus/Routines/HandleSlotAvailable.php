<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;

final readonly class HandleSlotAvailable
{
    public function __construct(private SlotFixture $fixture) {}

    public function perform(SlotAvailable $action, ActionIdentity $identity): ActionResult
    {
        $this->fixture->recordCheck($identity);

        return ActionResult::returned($action->slot !== 'A');
    }
}
