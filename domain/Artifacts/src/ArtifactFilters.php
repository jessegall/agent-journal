<?php

declare(strict_types=1);

namespace Domain\Artifacts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Artifacts\Models\Artifact;
use Override;

/**
 * Which artifacts to read.
 *
 * @extends ResourceFilters<Artifact>
 */
final readonly class ArtifactFilters extends ResourceFilters
{
    /**
     * The ones the actor may read.
     */
    public static function visibleTo(Actor $actor): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->visibleTo($actor));
    }

    /**
     * The newest number first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->orderByDesc('number'));
    }
}
