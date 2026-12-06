<?php

declare(strict_types=1);

namespace Tests\Fixtures\Bus\Routines;

use App\Bus\Routines\Routine;

final class InvalidRunRoutine extends Routine
{
    public function run(SlotInput $input): string
    {
        return $input->slot;
    }
}
