<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\ChatAgentTextShown;
use Domain\Chat\Support\AgentTextFeed;
use Domain\Chat\Support\ChatAgentTextReader;
use Domain\Chat\Support\ChatViewerReader;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the text of the current turn to the viewers of its chat when the turn starts, stops or ends. A tool changes
 * nothing about it: each piece of the text was sent as it was written.
 */
#[DisplayOnly]
final readonly class ShowAgentText implements NewestDisplay
{
    public function __construct(
        private ChatAgentTextReader $texts,
        private ChatViewerReader $viewers,
        private AgentTextFeed $feed,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the text as the chat reads it on a visit; nothing to a chat without viewers, nor for a call that leaves it as it is.
     */
    public function handle(DriverRunShownEvent $event): void
    {
        if (self::shownBy($event)->isEmpty() || $this->leavesTextAsIs($event)) {
            return;
        }

        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            $viewerIds = $this->viewers->idsOf($inboxId, $event->actorId);

            if ($viewerIds !== []) {
                $text = $this->texts->textIn($inboxId);

                $this->events->dispatch(new ChatAgentTextShown($viewerIds, $event->subject, $text));
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function shownBy(object $event): Option
    {
        if (! $event instanceof DriverRunShownEvent || ($event instanceof HookCalled && ! self::changesText($event))) {
            return new None();
        }

        return new Some("{$event->subject} {$event->actorId}");
    }

    /**
     * Whether the call starts and ends no turn in a run that wrote nothing, so there is no text to show or to take away.
     */
    private function leavesTextAsIs(DriverRunShownEvent $event): bool
    {
        return $event instanceof HookCalled
            && ! $event->changesTurn
            && ! $this->feed->hasWritten(self::originOf($event));
    }

    /**
     * The run the event is about.
     */
    private static function originOf(DriverRunShownEvent $event): RunOrigin
    {
        return new RunOrigin($event->runId, $event->actorId, $event->subject);
    }

    /**
     * Whether the call changes the turn whose text the chat shows.
     */
    private static function changesText(HookCalled $call): bool
    {
        if ($call->isNativeLifecycle()) {
            return $call->changesTurn;
        }

        return $call->changesWhatShows;
    }
}
