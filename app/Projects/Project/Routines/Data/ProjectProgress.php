<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Data\Attributes\Rules\ExternalId;
use App\Projects\Data\CloneProgressData;
use Spatie\LaravelData\Data;

final class ProjectProgress extends Data implements RoutineData
{
    public function __construct(
        #[ExternalId('Docker')]
        public readonly string $containerId,
        public readonly bool $isFollowing,
        public readonly CloneProgressData|null $progress = null,
    ) {}
}
