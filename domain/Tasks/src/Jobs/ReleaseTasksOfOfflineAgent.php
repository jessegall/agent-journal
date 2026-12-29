<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Presence\Contracts\PresenceReader;
use App\Engine\Settings\Contracts\Settings;
use Carbon\CarbonImmutable;
use Domain\Tasks\Commands\ReleaseOfflineTasks\ReleaseOfflineTasksCommand;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Takes the tasks of an agent that has been away as long as the setting says, on the queue once that time has passed.
 */
final class ReleaseTasksOfOfflineAgent implements Job, ShouldQueue
{
    use Queueable;

    /**
     * The setting that holds how many hours offline cost an agent its tasks.
     */
    public const string HOURS = 'tasks.offline_hours';

    public function __construct(public readonly string $actorId, public readonly int $hours)
    {
        $this->delay(CarbonImmutable::now()->addHours($hours));
    }

    /**
     * Releases them when the agent gave no sign in all that time.
     */
    public function handle(PresenceReader $presence, Settings $settings, CommandBus $commands): void
    {
        if ($presence->isOnline($this->actorId)) {
            return;
        }

        $longAgo = CarbonImmutable::now()->subHours($settings->numberOf(self::HOURS));

        foreach ($presence->lastSignAt($this->actorId) as $lastSign) {
            if ($lastSign->lessThanOrEqualTo($longAgo)) {
                $commands->dispatch(new ReleaseOfflineTasksCommand($this->actorId));
            }
        }
    }
}
