<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Data;

use App\Projects\Data\CloneProgressData;
use App\Bus\Routines\RoutineData;
use Spatie\LaravelData\Data;

final class ProjectProgress extends Data implements RoutineData
{
    public function __construct(
        public readonly string $containerId,
        public readonly bool $following,
        public readonly CloneProgressData|null $progress,
    ) {}
}
