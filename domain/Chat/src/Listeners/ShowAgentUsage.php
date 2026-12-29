<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\ChatAgentUsageShown;
use Domain\Chat\Support\ChatAgentUsageReader;
use Domain\Chat\Support\ChatViewerReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the open chat what its agent has in use, each time the agent reports limits or its context changed, and at the
 * end of its turn.
 */
#[DisplayOnly]
final readonly class ShowAgentUsage implements NewestDisplay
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
        if (self::shownBy($event)->isEmpty()) {
            return;
        }

        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            $viewerIds = $this->viewers->idsOf($inboxId, $event->actorId);

            if ($viewerIds === []) {
                continue;
            }

            foreach ($this->agents->findMany(AgentFilters::forActors($event->actorId)) as $agent) {
                $usage = $this->usage->usageOf($agent, self::reportedPercentOf($event));

                $this->events->dispatch(new ChatAgentUsageShown($viewerIds, $event->subject, $usage));
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if (! $event instanceof HookCalled && ! $event instanceof DriverRunEnded) {
            return new None();
        }

        if (self::reportsNothing($event)) {
            return new None();
        }

        return new Some("{$event->subject} {$event->actorId}");
    }

    /**
     * How full the context is by the call itself; none for the end of a run, and for a call after which nobody knows.
     *
     * @param  HookCalled|DriverRunEnded  $event
     * @return Option<int>
     */
    private static function reportedPercentOf(HookCalled|DriverRunEnded $event): Option
    {
        if ($event instanceof HookCalled) {
            return $event->contextPercent;
        }

        return new None();
    }

    /**
     * Whether the event is a call that reports no usage and changes neither the context nor anything else a chat shows.
     */
    private static function reportsNothing(HookCalled|DriverRunEnded $event): bool
    {
        if (! $event instanceof HookCalled || $event->changesContext) {
            return false;
        }

        return $event->usageReport->isEmpty() && ($event->isNativeLifecycle() || ! $event->changesWhatShows);
    }
}
