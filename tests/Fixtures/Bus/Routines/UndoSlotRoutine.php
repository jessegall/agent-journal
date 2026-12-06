<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Routine;
use Generator;

final class UndoSlotRoutine extends Routine
{
    /**
     * @return Generator<int, mixed, mixed, never>
     */
    public function run(SlotInput $input): Generator
    {
        yield self::execute(new ReadSlowSlot($input->slot));
        yield self::execute(new ReadSlowSlot($input->slot));

        throw SlotInterrupted::beforeDescription();
    }
}
