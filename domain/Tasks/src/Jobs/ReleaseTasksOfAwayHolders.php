<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;
use Domain\Tasks\Commands\ReleaseOfflineTasks\ReleaseOfflineTasksCommand;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Takes the tasks of the agents that have been away for the hours of the setting, a page of holders each round.
 */
#[RunEvery(30)]
final class ReleaseTasksOfAwayHolders implements BusMessage, ShouldQueue
{
    /**
     * The cache key of the last holder looked at, while holders are left after it.
     */
    public const string CURSOR_KEY = 'tasks.away_holders.after';

    private const int PAGE_SIZE = 100;

    /**
     * Releases the tasks of the next page of holders that are away long enough.
     */
    public function handle(
        Settings $settings,
        PresenceReader $presence,
        UserReader $users,
        Repository $cache,
        CommandBus $commands,
    ): void {
        $longAgo = CarbonImmutable::now()->subHours($settings->numberOf(ReleaseTasksOfOfflineAgent::HOURS));
        $holderIds = $this->nextHolderIds($cache);
        $userIds = array_map(static fn (Actor $user): string => $user->actorId(), $users->among($holderIds));
        $agentIds = array_values(array_diff($holderIds, $userIds));
        $away = array_values(array_diff($agentIds, $presence->onlineAmong($agentIds)));

        foreach ($presence->lastSignsAt($away) as $holderId => $lastSign) {
            if ($lastSign->lessThanOrEqualTo($longAgo)) {
                $latest = $presence->lastSignAt($holderId);

                $this->releaseWhenStillAway($holderId, $longAgo, $commands, $latest);
            }
        }
    }

    /**
     * The holders of the next page, and keeps where the round after it goes on.
     *
     * @param  Repository  $cache
     * @return list<string>
     */
    private function nextHolderIds(Repository $cache): array
    {
        $after = Option::fromValue($cache->get(self::CURSOR_KEY));

        $holderIds = Task::query()->withStatuses(TaskStatus::Open, TaskStatus::Started)->holderIds()
            ->holdersAfter($after)
            ->toBase()
            ->limit(self::PAGE_SIZE)
            ->pluck('holder_actor_id')
            ->all();

        $holderIds = array_values(array_map(strval(...), $holderIds));

        if (count($holderIds) < self::PAGE_SIZE) {
            $cache->forget(self::CURSOR_KEY);
        } else {
            $cache->forever(self::CURSOR_KEY, array_last($holderIds));
        }

        return $holderIds;
    }

    /**
     * Releases the tasks of the agent unless it gave a sign since the page was read.
     *
     * @param  Option<CarbonImmutable>  $latest
     */
    private function releaseWhenStillAway(
        string $holderId,
        CarbonImmutable $longAgo,
        CommandBus $commands,
        Option $latest = new None(),
    ): void {
        foreach ($latest as $lastSign) {
            if ($lastSign->lessThanOrEqualTo($longAgo)) {
                $commands->dispatch(new ReleaseOfflineTasksCommand($holderId));
            }
        }
    }
}
