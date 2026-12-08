<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Exceptions\RoutineTimedOut;
use App\Bus\Routines\Routine;
use App\Bus\Routines\Update;
use Generator;

final class WaitForSlotRoutine extends Routine
{
    private bool $hasChanged = false;

    /**
     * @return Generator<int, mixed, mixed, string>
     */
    public function run(SlotInput $input): Generator
    {
        yield self::await(fn () => $this->hasChanged, 'slot-changed', $input);
        $this->hasChanged = false;
        $pending = self::await(fn () => $this->hasChanged, 'slot-changed-again', $input);

        try {
            yield self::timeout(5, $pending);
        } catch (RoutineTimedOut) {
            yield self::execute(new SlotAvailable($input->slot));

            return 'expired';
        }

        return 'changed';
    }

    /**
     * @return Generator<int, mixed, mixed, bool>
     */
    #[Update]
    public function observe(SlotNotice $notice): Generator
    {
        if ($notice->isRelevant) {
            yield self::execute(new SlotAvailable($notice->slot));
        } else {
            yield self::execute(new DescribeSlot($notice->slot, false));
        }

        $this->hasChanged = $this->hasChanged || $notice->isRelevant;

        return $notice->isRelevant;
    }
}
