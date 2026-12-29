<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Presence\Contracts\PresenceReader;
use Closure;
use Domain\Core\Agents\Support\AgentRunnerResolver;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives the actors of the agents that run in a place of their own, such as a terminal, and are offline.
 *
 * @implements ResultFormat<list<string>>
 */
#[Scoped]
final readonly class AwayActorIds implements ResultFormat
{
    public function __construct(
        private AgentRunnerResolver $runners,
        private PresenceReader $presence,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        $actorIds = $filters->textsOf($query, 'actor_id');

        if ($actorIds === []) {
            return [];
        }

        $claimedIds = $this->runners->claimedAmong($actorIds);

        return array_values(array_diff($claimedIds, $this->presence->onlineAmong($claimedIds)));
    }
}
