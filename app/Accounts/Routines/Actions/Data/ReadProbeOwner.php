<?php

declare(strict_types=1);

namespace App\Accounts\Routines\Actions\Data;

use App\Accounts\Routines\Data\RunningProbe;
use App\Bus\Routines\Contracts\RoutineData;
use Spatie\LaravelData\Data;

final class ReadProbeOwner extends Data implements RoutineData
{
    public function __construct(public readonly RunningProbe $running) {}
}
