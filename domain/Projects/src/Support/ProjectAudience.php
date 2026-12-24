<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Records\Contracts\AudienceSource;
use App\Engine\Records\Dto\Audience;
use Domain\Projects\Contracts\WorkingProjectReader;
use Override;

/**
 * Has an agent find what is shared with the project it works in.
 */
final readonly class ProjectAudience implements AudienceSource
{
    public function __construct(private WorkingProjectReader $working) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function audiencesOf(string $actorId): array
    {
        return array_map(Audience::ofProject(...), [...$this->working->projectOf($actorId)]);
    }
}
