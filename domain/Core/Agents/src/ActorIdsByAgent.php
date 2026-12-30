<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Closure;
use Override;

/**
 * Gives the actor id of each selected agent by the id of the agent, and builds no record.
 *
 * @implements ResultFormat<array<string, string>>
 */
final readonly class ActorIdsByAgent implements ResultFormat
{
    /**
     * {@inheritDoc}
     *
     * @return array<string, string>
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        return $filters->textsByIdOf($query, 'actor_id');
    }
}
