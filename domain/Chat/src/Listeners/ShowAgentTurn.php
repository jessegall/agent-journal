<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Data\ChatStopData;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Support\ChatViewerReader;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the current turn state to viewers of its chat when the turn starts, stops or ends.
 */
#[DisplayOnly]
final readonly class ShowAgentTurn implements NewestDisplay
{
    public function __construct(
        private DriverRunStore $runs,
        private ChatViewerReader $viewers,
        private ChatMemberCache $members,
        private Dispatcher $events,
    ) {}

    /**
     * Publishes the current stop action from the same run the chat reads on a visit. The end of the run lets go of the
     * members kept while it worked.
     */
    public function handle(DriverRunShownEvent $event): void
    {
        if (self::shownBy($event)->isEmpty()) {
            return;
        }

        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            $this->showIn($inboxId, $event);

            if ($event instanceof DriverRunEnded) {
                $this->members->forget($inboxId);
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if (! $event instanceof DriverRunShownEvent) {
            return new None();
        }

        if ($event instanceof HookCalled && ! $event->changesWhatShows) {
            return new None();
        }

        return new Some("{$event->subject} {$event->actorId}");
    }

    /**
     * Sends the turn state to the viewers of the chat; nothing when it has none.
     */
    private function showIn(string $inboxId, DriverRunShownEvent $event): void
    {
        $viewerIds = $this->viewers->idsOf($inboxId, $event->actorId);

        if ($viewerIds === []) {
            return;
        }

        $filters = DriverRunFilters::bySubjects($event->subject)->working();
        $stop = $this->runs->findFirst($filters)->map(ChatStopData::ofRun(...));

        $this->events->dispatch(new ChatAgentTurnShown($viewerIds, $event->subject, $stop));
    }
}
