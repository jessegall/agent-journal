<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use Generator;

final class SlotReceipt
{
    /**
     * @return Generator<int, mixed, mixed, int>
     */
    public function handle(SlotProgress $input): Generator
    {
        yield new SlotAvailable($input->plan->slot);

        return $input->completed;
    }
}
