<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\ChatAgentUsageShown;
use Domain\Chat\Support\ChatAgentUsageReader;
use Domain\Chat\Support\ChatViewerReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends the open chat what its agent has in use, each time the agent reports it, after a compaction and at the end of
 * its turn.
 */
#[DisplayOnly]
final readonly class ShowAgentUsage
{
    public function __construct(
        private ChatViewerReader $viewers,
        private AgentsApi $agents,
        private ChatAgentUsageReader $usage,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the usage to the viewers of the run's chat; nothing for a tool use that reports none.
     */
    public function handle(HookCalled|DriverRunEnded $event): void
    {
        if (self::reportsNothing($event)) {
            return;
        }

        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            $viewerIds = $this->viewers->idsOf($inboxId, $event->actorId);

            if ($viewerIds === []) {
                continue;
            }

            foreach ($this->agents->findMany(AgentFilters::forActors($event->actorId)) as $agent) {
                $usage = $this->usage->usageOf($agent);

                $this->events->dispatch(new ChatAgentUsageShown($viewerIds, $event->subject, $usage));
            }
        }
    }

    /**
     * Whether the event is a call that reports no usage, changes nothing a chat shows and follows no compaction.
     */
    private static function reportsNothing(HookCalled|DriverRunEnded $event): bool
    {
        if (! $event instanceof HookCalled || $event->isAfterCompaction) {
            return false;
        }

        return $event->usageReport->isEmpty() && ! $event->changesWhatShows;
    }
}
