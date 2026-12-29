<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Options\Option;
use Closure;
use Override;

/**
 * Gives the owner of each selected agent that has one.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class OwnerActorIds implements ResultFormat
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        $owners = $filters->textsOf($query->whereNotNull('owner_actor_id'), 'owner_actor_id');

        return array_map(static fn (mixed $owner): string => (string) Option::plainValueOf($owner), $owners);
    }
}
