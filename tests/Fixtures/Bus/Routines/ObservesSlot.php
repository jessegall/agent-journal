<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Routine;
use App\Bus\Routines\Update;
use Generator;

trait ObservesSlot
{
    /**
     * @return Generator<int, mixed, mixed, bool>
     */
    #[Update]
    public function observe(SlotNotice $notice): Generator
    {
        yield Routine::execute(new SlotAvailable($notice->slot));

        return $notice->isRelevant;
    }
}
