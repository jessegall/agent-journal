<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Http\Data\PanelItemData;
use Domain\Chat\Data\StartedAgentPanelItemData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\WorkProgress;

/**
 * Writes a child agent as its row in the list of the chat it was started in.
 */
final readonly class StartedAgentRowWriter
{
    public function __construct(private DriverRegistry $drivers, private DriverRunStore $runs) {}

    /**
     * The driver of the newest run of each agent that has one, by the id of its actor, read for all of them at once.
     *
     * @param  list<string>  $actorIds
     * @return array<string, class-string<Driver>>
     */
    public function lastRunDriversOf(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        return $this->runs->findMany(DriverRunFilters::newestOfActors($actorIds))
            ->mapWithKeys(static fn (DriverRunContract $run): array => [$run->actorId => $run->driver])
            ->all();
    }

    /**
     * The row, which opens the child agent beside the chat.
     *
     * @param  AgentContract  $agent
     * @param  WorkProgress  $progress
     * @param  string  $inboxId
     * @param  array<string, class-string<Driver>>  $lastRunDrivers  as lastRunDriversOf() gives them
     * @return PanelItemData
     */
    public function rowOf(AgentContract $agent, WorkProgress $progress, string $inboxId, array $lastRunDrivers): PanelItemData
    {
        $address = route('chats.subagents.show', [
            'inbox' => $inboxId,
            'record' => $agent->id,
        ]);

        $awaited = $progress->awaitedAgentId()->map(TalkAddress::ofStarted($inboxId, ?));

        $driver = $this->drivers->markOf($agent->driver);

        return StartedAgentPanelItemData::ofChild(
            $agent,
            $progress,
            $driver,
            $address,
            $awaited,
            Option::fromArraysValue($lastRunDrivers, $agent->actorId),
        );
    }
}
