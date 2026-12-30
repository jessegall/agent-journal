<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Domains\Ids;
use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use Domain\Core\Agents\Jobs\EndProgramsOfAgent;

/**
 * Gives what ends all work of an agent that goes: its processes, its open runs and its presence, so its container stops.
 */
final readonly class AgentWorkEnder
{
    public function __construct(private DriverRunStore $runs) {}

    /**
     * The commands that end the work at once, with those that wait in the line first.
     *
     * @param  string  $actorId
     * @param  StopReason  $reason
     * @return list<StopProcessCommand|EndDriverRunCommand|MarkActorOfflineCommand>
     */
    public function commandsFor(string $actorId, StopReason $reason): array
    {
        $ends = array_map(
            static fn (string $runId): EndDriverRunCommand => new EndDriverRunCommand($runId),
            $this->openRunIdsOf($actorId),
        );

        return [...$this->stopsFor($actorId, $reason), ...$ends, new MarkActorOfflineCommand($actorId)];
    }

    /**
     * The same for an agent that only leaves the lists: its programs end right after, so nobody waits for that.
     *
     * @param  string  $actorId
     * @return list<StopProcessCommand|EndProgramsOfAgent|MarkActorOfflineCommand>
     */
    public function messagesFor(string $actorId): array
    {
        $runIds = $this->openRunIdsOf($actorId);
        $ends = $this->ends($runIds);

        return [...$this->stopsFor($actorId, StopReason::CleanedUp), new MarkActorOfflineCommand($actorId), ...$ends];
    }

    /**
     * The commands that stop its processes, those that wait in the line first.
     *
     * @param  string  $actorId
     * @param  StopReason  $reason
     * @return list<StopProcessCommand>
     */
    private function stopsFor(string $actorId, StopReason $reason): array
    {
        $stops = [];

        foreach (Process::query()->onMachineOf($actorId)->pendingInBackground()->oldest('status')->get() as $process) {
            $stops[] = new StopProcessCommand($process->id, $reason);
        }

        return $stops;
    }

    /**
     * The ids of its runs that did not end.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function openRunIdsOf(string $actorId): array
    {
        return $this->runs->findMany(DriverRunFilters::byActors($actorId)->open(), new Ids());
    }

    /**
     * What ends the programs of the runs, when there are any.
     *
     * @param  list<string>  $runIds
     * @return list<EndProgramsOfAgent>
     */
    private function ends(array $runIds): array
    {
        if ($runIds === []) {
            return [];
        }

        return [new EndProgramsOfAgent($runIds)];
    }
}
