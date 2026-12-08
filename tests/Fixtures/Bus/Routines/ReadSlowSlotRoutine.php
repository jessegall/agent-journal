<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineTimedOut;
use App\Bus\Routines\Routine;
use Generator;

final class ReadSlowSlotRoutine extends Routine
{
    /**
     * @return Generator<int, mixed, mixed, string>
     */
    public function run(SlotInput $input): Generator
    {
        try {
            yield self::timeout(5, self::execute(new ReadSlowSlot($input->slot)));
        } catch (RoutineTimedOut) {
            return 'expired';
        }

        return 'completed';
    }
}
