<?php

declare(strict_types=1);

namespace Domain\Projects;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * Selects an actor's checkouts, including those that ended and still have a copy.
 *
 * @extends ResourceFilters<ProjectCheckout>
 */
final readonly class ProjectCheckoutFilters extends ResourceFilters
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->latest('id'));
    }

    /**
     * Keeps the checkouts held by the actor.
     */
    public static function forActor(string $actorId): self
    {
        return self::all()->whereBounded(static fn (ModelQuery $query): ModelQuery => $query->forActor($actorId));
    }
}
