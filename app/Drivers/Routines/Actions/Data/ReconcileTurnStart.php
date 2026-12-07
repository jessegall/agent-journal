<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Drivers\Routines\Data\ContainerReference;
use App\Drivers\Routines\Data\TurnInput;
use Spatie\LaravelData\Data;

final class ReconcileTurnStart extends Data implements RoutineData
{
    public function __construct(
        public readonly TurnInput $turn,
        public readonly ContainerReference|null $container = null,
    ) {}
}
