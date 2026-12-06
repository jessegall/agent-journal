<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Routine;
use Generator;

final class SlotReceipt
{
    /**
     * @return Generator<int, mixed, mixed, int>
     */
    public function handle(SlotProgress $input): Generator
    {
        yield Routine::execute(new SlotAvailable($input->plan->slot));

        return $input->completed;
    }
}
