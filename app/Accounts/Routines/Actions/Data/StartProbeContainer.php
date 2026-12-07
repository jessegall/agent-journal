<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions\Data;

use App\Accounts\Routines\Data\ProbeStart;
use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Data;

final class StartProbeContainer extends Data implements RoutineData
{
    public function __construct(public readonly ProbeStart $start) {}
}
