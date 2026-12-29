<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;
use Domain\Tasks\Commands\ReleaseOfflineTasks\ReleaseOfflineTasksCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Takes the tasks of the agents that have been away for the hours of the setting, also of those that left before.
 */
#[RunEvery(30)]
final class ReleaseTasksOfAwayHolders implements BusMessage, ShouldQueue
{
    private const int BATCH_SIZE = 20;

    /**
     * Releases the tasks of up to a batch of them.
     */
    public function handle(
        Settings $settings,
        PresenceReader $presence,
        UserActorType $users,
        CommandBus $commands,
    ): void {
        $holderIds = Task::query()->withStatuses(TaskStatus::Open, TaskStatus::Started)->holderIds()
            ->toBase()
            ->pluck('holder_actor_id')
            ->filter()
            ->values()
            ->all();

        $away = array_diff($holderIds, $presence->onlineAmong($holderIds));
        $longAgo = CarbonImmutable::now()->subHours($settings->numberOf(ReleaseTasksOfOfflineAgent::HOURS));
        $released = 0;

        foreach ($away as $holderId) {
            if ($released === self::BATCH_SIZE) {
                return;
            }

            if ($users->includesAnyOf([$holderId])) {
                continue;
            }

            foreach ($presence->lastSignAt($holderId) as $lastSign) {
                if ($lastSign->lessThanOrEqualTo($longAgo)) {
                    $commands->dispatch(new ReleaseOfflineTasksCommand($holderId));

                    $released++;
                }
            }
        }
    }
}
