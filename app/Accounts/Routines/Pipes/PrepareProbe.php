<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Pipes;

use App\Accounts\Routines\Actions\Data\PrepareProbeFolder;
use App\Accounts\Routines\Data\ProbeInput;
use App\Accounts\Routines\Data\ProbePlan;
use App\Bus\Routines\Routine;
use Generator;

final readonly class PrepareProbe
{
    /**
     * @return Generator<int, mixed, mixed, ProbePlan>
     */
    public function handle(ProbeInput $probe): Generator
    {
        return yield Routine::execute(PrepareProbeFolder::from(['probe' => $probe]));
    }
}
