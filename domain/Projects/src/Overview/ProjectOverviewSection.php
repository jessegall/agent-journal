<?php

declare(strict_types=1);

namespace Domain\Projects\Overview;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Overview\Contracts\OverviewSection;
use Domain\Projects\Support\ProjectLineReader;
use Override;

/**
 * The projects an agent in a container holds in its overview.
 */
final readonly class ProjectOverviewSection implements OverviewSection
{
    public function __construct(private ProjectLineReader $lines) {}

    #[Override]
    public function heading(): string
    {
        return __('projects.overview.heading');
    }

    #[Override]
    public function priority(): int
    {
        return 1100;
    }

    #[Override]
    public function linesFor(Actor $actor): array
    {
        return $this->lines->linesFor($actor->actorId());
    }
}
