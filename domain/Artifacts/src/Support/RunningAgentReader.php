<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Resources\ProcessResource;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;

/**
 * Reads whether an agent is still at work, itself or through what it started.
 */
final readonly class RunningAgentReader
{
    public function __construct(
        private AgentsApi $agents,
        private DriverRunStore $runs,
        private ProcessReader $processes,
    ) {}

    /**
     * The agent and every agent below it.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function withStartedBy(string $actorId): array
    {
        $below = $this->agents->findMany(AgentFilters::below($actorId))
            ->map(static fn (AgentContract $agent): string => $agent->actorId)->values()->all();

        return [$actorId, ...$below];
    }

    /**
     * Whether one of them is in a turn, or a command in the background of one may still write files.
     */
    public function isAtWork(string $actorId): bool
    {
        $actorIds = $this->withStartedBy($actorId);

        return $this->runs->exists(DriverRunFilters::byActors($actorIds)->inTurn()->open())
            || array_any($this->processes->runningInBackgroundOfAny($actorIds), self::mayWrite(...));
    }

    /**
     * Whether the process is one that ends, such as a test or a build, and not a server or a monitor.
     */
    private static function mayWrite(ProcessResource $process): bool
    {
        return $process->type->mayWriteFiles();
    }
}
