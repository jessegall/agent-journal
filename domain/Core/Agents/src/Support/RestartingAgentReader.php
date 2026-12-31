<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Sessions\Contracts\DriverRunContract;
use Domain\Core\Agents\Models\AgentRestart;
use Illuminate\Support\Collection;

/**
 * Finds which agents the journal starts again after they dropped out, so nothing else wakes them first.
 */
final readonly class RestartingAgentReader
{
    public function __construct(private RestartableAgentReader $agents, private AgentWorkReader $work) {}

    /**
     * Those of the actors that wait for a try or run one, and those whose newest run broke off in work that gets one,
     * also before that is noted.
     *
     * @param  list<string>  $actorIds
     * @param  Collection<array-key, covariant DriverRunContract>  $newestRuns
     * @return list<string>
     */
    public function among(array $actorIds, Collection $newestRuns): array
    {
        $waiting = AgentRestart::query()->forActorIds($actorIds)->waiting()->textsOf('actor_id');

        $brokenOff = $newestRuns
            ->filter(static fn (DriverRunContract $run): bool => $run->isCutShort)
            ->map(static fn (DriverRunContract $run): string => $run->actorId)
            ->intersect($actorIds)
            ->filter($this->isToBeStarted(...))
            ->values()
            ->all();

        return array_values(array_unique([...$waiting, ...$brokenOff]));
    }

    /**
     * Whether the journal may start the agent again and it has work to go on with.
     */
    private function isToBeStarted(string $actorId): bool
    {
        return $this->agents->agentOf($actorId)->isDefined() && $this->work->loudWorkOf($actorId) !== [];
    }
}
