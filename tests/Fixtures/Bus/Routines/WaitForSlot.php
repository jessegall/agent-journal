<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use Generator;

final class WaitForSlot
{
    /**
     * @return Generator<int, mixed, mixed, SlotProgress>
     */
    public function handle(SlotProgress $input): Generator
    {
        yield $input->pause();

        return $input;
    }
}
