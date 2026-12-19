<?php

declare(strict_types=1);

namespace Domain\Core\Actors;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Actors\Models\Actor;

/**
 * Which actors to read.
 *
 * @extends ResourceFilters<Actor>
 */
final readonly class ActorFilters extends ResourceFilters
{
    /**
     * Every actor, the newest first.
     */
    public static function all(): self
    {
        return new self()->inOrder(static fn (ModelQuery $query): ModelQuery => $query->latest('id'));
    }
}
