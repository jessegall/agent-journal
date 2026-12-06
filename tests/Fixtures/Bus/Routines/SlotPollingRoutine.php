<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Routine;
use App\Bus\Routines\Exceptions\RoutineTimedOut;
use Generator;

final class SlotPollingRoutine extends Routine
{
    use ObservesSlot;

    /**
     * @return Generator<int, mixed, mixed, int>
     */
    public function run(SlotPlan $input): Generator
    {
        yield self::execute(new SlotAvailable($input->slot));
        $progress = new SlotProgress($input);

        do {
            try {
                yield $progress->pause();
            } catch (RoutineTimedOut) {
                return 0;
            }
            yield self::execute(new ReadSlowSlot($input->slot));
            $progress = $progress->afterPoll();
        } while ($progress->shouldPollAgain());

        yield self::execute(new SlotAvailable($input->slot));

        return $progress->completed;
    }
}
