<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\ActionIdentity;
use App\Bus\Routines\ActionResult;

final readonly class HandleReadSlowSlot
{
    public function __construct(private SlotFixture $fixture) {}

    public function run(ReadSlowSlot $action, ActionIdentity $identity): ActionResult
    {
        $this->fixture->recordSlowCheck($identity);

        return ActionResult::withUndo($action->slot, new SlotAvailable($action->slot));
    }
}
