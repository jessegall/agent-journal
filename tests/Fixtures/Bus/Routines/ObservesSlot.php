<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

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
        yield new SlotAvailable($notice->slot);

        return $notice->isRelevant;
    }
}
