<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Support\ChatViewerReader;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends the current turn state to viewers of its chat when the turn starts, stops or ends.
 */
#[DisplayOnly]
final readonly class ShowAgentTurn
{
    public function __construct(
        private DriverRunStore $runs,
        private ChatViewerReader $viewers,
        private Dispatcher $events,
    ) {}

    /**
     * Publishes the current stop action from the same run the chat reads on a visit.
     */
    public function handle(DriverRunShownEvent $event): void
    {
        if ($event instanceof HookCalled && ! $event->changesWhatShows) {
            return;
        }

        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            $viewers = $this->viewers->idsOf($inboxId, $event->actorId);

            if ($viewers === []) {
                continue;
            }

            $stop = $this->runs->workingRunOf($event->subject)->map(ChatStopData::ofRun(...));

            $this->events->dispatch(new ChatAgentTurnShown($viewers, $event->subject, $stop));
        }
    }
}
