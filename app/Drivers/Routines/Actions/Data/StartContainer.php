<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Actions\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Drivers\Routines\Data\ContainerReference;
use Spatie\LaravelData\Data;

final class StartContainer extends Data implements RoutineData
{
    public function __construct(
        public readonly ContainerReference $container,
    ) {}
}
