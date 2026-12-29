<?php

declare(strict_types=1);

namespace Domain\Tasks\Listeners;

use App\Engine\Presence\Events\ActorPresenceWentOffline;
use App\Engine\Settings\Contracts\Settings;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Jobs\ReleaseTasksOfOfflineAgent;
use Domain\Tasks\Models\Task;
use Illuminate\Contracts\Bus\Dispatcher;

/**
 * Plans the release of the tasks of an actor that went offline with some.
 */
final readonly class ReleaseTasksOfAgentAway
{
    public function __construct(private Settings $settings, private Dispatcher $jobs) {}

    /**
     * Looks only at who holds an open or started task.
     */
    public function handle(ActorPresenceWentOffline $event): void
    {
        $holds = Task::query()->heldBy($event->actorId)->withStatuses(TaskStatus::Open, TaskStatus::Started)->exists();

        if ($holds) {
            $hours = $this->settings->numberOf(ReleaseTasksOfOfflineAgent::HOURS);

            $this->jobs->dispatch(new ReleaseTasksOfOfflineAgent($event->actorId, $hours));
        }
    }
}
