<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Data;

use App\Drivers\Routines\Data\StoredContainerStart;
use App\Bus\Routines\RoutineData;
use Spatie\LaravelData\Data;

final class ProjectCommandPlan extends Data implements RoutineData
{
    public function __construct(
        public readonly ProjectCommandInput $command,
        public readonly StoredContainerStart $start,
    ) {}
}
