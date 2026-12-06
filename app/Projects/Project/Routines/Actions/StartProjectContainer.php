<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Bus\Routines\RoutineData;
use App\Drivers\Routines\Data\ContainerReference;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
use Spatie\LaravelData\Data;

final class StartProjectContainer extends Data implements RoutineData
{
    public function __construct(
        public readonly ProjectCommandInput $command,
        public readonly ContainerReference $container,
    ) {}
}
