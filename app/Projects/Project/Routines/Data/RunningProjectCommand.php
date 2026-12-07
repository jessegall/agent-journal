<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Data;

use App\Bus\Routines\Contracts\RoutineData;
use App\Drivers\Routines\Data\ContainerReference;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;

final class RunningProjectCommand extends Data implements RoutineData
{
    public function __construct(
        public readonly ProjectCommandInput $command,
        public readonly ContainerReference $container,
        public readonly string $deadlineAt,
        public readonly ProjectProgress $progress,
    ) {}

    public function deadline(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->deadlineAt);
    }

    public function withProgress(ProjectProgress $progress): self
    {
        return clone ($this, ['progress' => $progress]);
    }

    public function hasChanged(ProjectProgress $progress): bool
    {
        return $progress->containerId === $this->container->id && $this->progress->toArray() !== $progress->toArray();
    }
}
