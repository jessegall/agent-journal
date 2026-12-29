<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Machine\MachineShares;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Settings\Contracts\Settings;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\FreeAgentActorIds;
use Domain\Tasks\Commands\StartNextTask\StartNextTaskCommand;
use Domain\Tasks\Enums\TaskNews;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\States\TasksRootState;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Starts the next task of one agent that is free, while fewer agents work than may work at once.
 */
final readonly class HandOutNextTask implements Job, ShouldQueue
{
    private const int AGENTS_LIMIT = 100;

    public function __construct(public string $actorId) {}

    /**
     * Starts the task, notifies the agent, and looks again after a while whether the agent began.
     */
    public function handle(
        Settings $settings,
        AgentsApi $agents,
        FreeAgentActorIds $free,
        PresenceReader $presence,
        DriverRunStore $runs,
        CommandBus $commands,
        Dispatcher $jobs,
    ): void {
        if ($settings->isOn(TasksRootState::AGENTS_CHOOSE)) {
            return;
        }

        $filters = AgentFilters::forActors($this->actorId)->listed()->undismissed();

        if ($agents->findMany($filters, $free) === [] || ! self::hasPlace($settings, $agents, $presence, $runs)) {
            return;
        }

        foreach ($commands->dispatch(new StartNextTaskCommand($this->actorId)) as $task) {
            $news = new NotifyTaskChange($task->id, $this->actorId, $this->actorId, TaskNews::Next);

            app()->call([$news, 'handle']);

            $jobs->dispatch(new ReturnUnbegunTask($task->id, $this->actorId, $task->holderRevision));
        }
    }

    /**
     * Whether another agent may be woken: those in a turn, and those with a task started, take a place.
     */
    private static function hasPlace(
        Settings $settings,
        AgentsApi $agents,
        PresenceReader $presence,
        DriverRunStore $runs,
    ): bool {
        $most = $settings->numberOf(MachineShares::AGENTS_AT_ONCE);

        if ($most === MachineShares::NO_LIMIT) {
            return true;
        }

        $filters = AgentFilters::forActors($presence->onlineActorIds())->listed()->undismissed();
        $listedIds = $agents->findMany($filters->limit(self::AGENTS_LIMIT))->pluck('actorId')->values()->all();

        if ($listedIds === []) {
            return true;
        }

        $inTurn = $runs->findMany(DriverRunFilters::byActors($listedIds)->inTurn())->pluck('actorId')->all();

        $working = Task::query()->withStatuses(TaskStatus::Started)->whereIn('holder_actor_id', $listedIds)
            ->holderIds()
            ->toBase()
            ->pluck('holder_actor_id')
            ->all();

        return count(array_unique([...$inTurn, ...$working])) < $most;
    }
}
