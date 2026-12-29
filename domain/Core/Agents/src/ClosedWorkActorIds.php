<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ActorIds;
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
use Illuminate\Container\Attributes\Scoped;

/**
 * Gives the actors of the agents whose work as a child agent is over: its inbox was closed, one of the two left it, or
 * the child agent that ran in the driver of another ended.
 *
 * @implements ResultFormat<list<string>>
 */
#[Scoped]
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

        [$natives, $others] = $agents->toBase()->partition(static fn (Agent $agent): bool => $agent->isNative());

        return [
            ...$this->endedAmong($natives->pluck('actor_id')->values()->all()),
            ...$this->closedAmong($others->pluck('id')->values()->all()),
        ];
    }

    /**
     * Those that ran in the driver of another agent and have no open run any more.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function endedAmong(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $openActorIds = $this->runs->findMany(DriverRunFilters::byActors(...$actorIds)->open(), new ActorIds());

        return array_values(array_diff($actorIds, $openActorIds));
    }

    /**
     * Those whose work does not stand any more; an agent that was given none has nothing to end.
     *
     * @param  list<string>  $childIds
     * @return list<string>  their actors
     */
    private function closedAmong(array $childIds): array
    {
        $works = AgentAssignment::query()->forChildren($childIds)->get()->load('message');

        return $works->whereNotIn('id', $this->assignments->openAmong($works))
            ->pluck('child_actor_id')
            ->values()
            ->all();
    }
}
