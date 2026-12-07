<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Drivers\Routines\Data\SessionInput;
use Spatie\LaravelData\Data;

final class PlanWorkContainer extends Data implements RoutineData
{
    public function __construct(
        public readonly SessionInput $session,
    ) {}
}
