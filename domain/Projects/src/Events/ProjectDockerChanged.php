<?php

declare(strict_types=1);

namespace Domain\Projects\Events;

use Domain\Projects\Enums\ProjectDockerStatus;

/**
 * A project's own Docker was turned on or off, started, stopped or changed state.
 */
final readonly class ProjectDockerChanged implements ProjectEvent
{
    public function __construct(
        public string $projectId,
        public int $number,
        public string $storeId,
        public ProjectDockerStatus $status,
    ) {}
}
