<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Action;
use App\Bus\Routines\Routine;
use Generator;

final class CheckSlotRoutine extends Routine
{
    /**
     * @return Generator<int, Action, bool|string, string>
     */
    public function run(SlotInput $input): Generator
    {
        /**
         * @var bool $available
         */
        $available = yield Routine::execute(new SlotAvailable($input->slot));

        /**
         * @var string $description
         */
        $description = yield Routine::execute(new DescribeSlot($input->slot, $available));

        return $description;
    }
}
