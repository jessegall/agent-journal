<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use Generator;

final class PollSlot
{
    /**
     * @return Generator<int, mixed, mixed, SlotProgress>
     */
    public function handle(SlotProgress $input): Generator
    {
        yield new ReadSlowSlot($input->plan->slot);

        return $input->afterPoll();
    }
}
