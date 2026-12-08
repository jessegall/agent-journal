<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Routine;
use Generator;

final class CheckSlotRoutine extends Routine
{
    /**
     * @return Generator<int, object, bool|string, string>
     */
    public function run(SlotInput $input): Generator
    {
        /**
         * @var bool $available
         */
        $available = yield new SlotAvailable($input->slot);

        /**
         * @var string $description
         */
        $description = yield new DescribeSlot($input->slot, $available);

        return $description;
    }
}
