<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Bus\Routines\RoutineData;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
use Spatie\LaravelData\Data;

final class PlanProjectCommand extends Data implements RoutineData
{
    public function __construct(
        public readonly ProjectCommandInput $command,
    ) {}
}
