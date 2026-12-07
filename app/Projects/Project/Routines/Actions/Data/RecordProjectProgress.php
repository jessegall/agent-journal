<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Projects\Project\Routines\Data\ProjectProgress;
use App\Projects\Project\Routines\Data\RunningProjectCommand;
use Spatie\LaravelData\Data;

final class RecordProjectProgress extends Data implements RoutineData
{
    public function __construct(
        public readonly RunningProjectCommand $running,
        public readonly ProjectProgress $progress,
    ) {}
}
