<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\Contracts\ResultFormat;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Closure;
use Domain\Core\Agents\Messages\AssignmentReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Illuminate\Support\Collection;
use Override;

/**
 * Gives the actors of the agents whose work as a child agent is over: its inbox was closed, one of the two left it, or
 * the child agent that ran in the driver of another ended.
 *
 * @implements ResultFormat<list<string>>
 */
final readonly class ClosedWorkActorIds implements ResultFormat
{
    public function __construct(private AssignmentReader $assignments, private DriverRunStore $runs) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(ResourceFilters $filters, ModelQuery $query, Closure $recordOf): array
    {
        /**
         * @var Collection<string, Agent> $agents
         */
        $agents = $filters->recordsOf($query);

        return $agents->filter($this->isOver(...))
            ->map(static fn (Agent $agent): string => $agent->actor_id)
            ->values()
            ->all();
    }

    /**
     * Whether the work of the child agent is over; an agent that was given none has nothing to end.
     */
    private function isOver(Agent $agent): bool
    {
        if ($agent->isNative()) {
            return ! $this->runs->exists(DriverRunFilters::byActors($agent->actor_id)->open());
        }

        return AgentAssignment::query()->forChildActor($agent->actor_id)->option()
            ->filterNot(fn (AgentAssignment $work): bool => $this->assignments->isOpen($work->asResource()))
            ->isDefined();
    }
}
