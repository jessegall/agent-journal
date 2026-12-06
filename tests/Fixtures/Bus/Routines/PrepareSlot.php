<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Routine;
use Generator;

final class PrepareSlot
{
    /**
     * @return Generator<int, mixed, mixed, SlotProgress>
     */
    public function handle(SlotPlan $input): Generator
    {
        yield Routine::execute(new SlotAvailable($input->slot));

        return new SlotProgress($input);
    }
}
