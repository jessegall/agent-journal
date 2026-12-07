<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Flow;
use App\Bus\Routines\Contracts\PipelineRoutine;
use App\Bus\Routines\PipeSequence;
use App\Bus\Routines\Routine;
use App\Bus\Routines\Exceptions\RoutineTimedOut;
use Generator;

final class SlotPipelineRoutine extends Routine implements PipelineRoutine
{
    use ObservesSlot;

    /**
     * @return list<class-string|Flow>
     */
    public static function pipes(): array
    {
        $loop = Flow::repeatWhile([WaitForSlot::class, PollSlot::class], self::shouldPoll(...));

        return [PrepareSlot::class, $loop, SlotReceipt::class];
    }

    /**
     * @return Generator<int, mixed, mixed, mixed>
     */
    public function run(SlotPlan $input): Generator
    {
        try {
            return yield from PipeSequence::for($this)->run($input);
        } catch (RoutineTimedOut) {
            return 0;
        }
    }

    private static function shouldPoll(SlotProgress $progress): bool
    {
        return $progress->shouldPollAgain();
    }
}
