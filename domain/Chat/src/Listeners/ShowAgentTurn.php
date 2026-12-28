<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\NewestDisplay;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Engine\Sessions\Events\HookCalled;
use Domain\Chat\Broadcasts\ChatAgentTextShown;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Support\ChatAgentTextReader;
use Domain\Chat\Support\ChatAgentTurnReader;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Support\ChatViewerReader;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the current turn to the viewers of its chat when it starts, stops or ends, and when its agent begins or finishes
 * a tool.
 */
#[DisplayOnly]
final readonly class ShowAgentTurn implements NewestDisplay
{
    public function __construct(
        private ChatAgentTurnReader $turns,
        private ChatAgentTextReader $texts,
        private ChatViewerReader $viewers,
        private ChatMemberCache $members,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the turn and its text as the chat reads them on a visit. The end of the run lets go of the members kept while it worked.
     */
    public function handle(DriverRunShownEvent|AgentStartEvent $event): void
    {
        if (self::shownBy($event)->isEmpty()) {
            return;
        }

        foreach (self::inboxIdOf($event) as $inboxId) {
            $this->showIn($inboxId, $event->actorId);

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
        if (! $event instanceof DriverRunShownEvent && ! $event instanceof AgentStartEvent) {
            return new None();
        }

        if ($event instanceof HookCalled && ! self::changesTurn($event)) {
            return new None();
        }

        return self::inboxIdOf($event)->map(static fn (string $inboxId): string => "{$inboxId} {$event->actorId}");
    }

    /**
     * Whether the call changes what a chat shows of the turn: also a tool the agent itself begins or finishes, as it works
     * or thinks by that.
     */
    private static function changesTurn(HookCalled $call): bool
    {
        $isToolUse = $call->isToolRequest() || $call->isToolFinish();

        return $call->changesWhatShows || ($isToolUse && ! $call->isNativeTool);
    }

    /**
     * The inbox the turn or the start is for; none for a turn about something else.
     *
     * @param  DriverRunShownEvent|AgentStartEvent  $event
     * @return Option<string>
     */
    private static function inboxIdOf(DriverRunShownEvent|AgentStartEvent $event): Option
    {
        if ($event instanceof AgentStartEvent) {
            return new Some($event->inboxId);
        }

        return InboxSubject::inboxIdOf($event->subject);
    }

    /**
     * Sends the turn to the viewers of the chat; nothing when it has none.
     */
    private function showIn(string $inboxId, string $actorId): void
    {
        $viewerIds = $this->viewers->idsOf($inboxId, $actorId);

        if ($viewerIds === []) {
            return;
        }

        $subject = InboxSubject::of($inboxId);

        $run = $this->turns->runIn($inboxId);
        $turn = $this->turns->turnWith($inboxId, $run);
        $text = $this->texts->textWith($run);

        $this->events->dispatch(new ChatAgentTurnShown($viewerIds, $subject, $turn));
        $this->events->dispatch(new ChatAgentTextShown($viewerIds, $subject, $text));
    }
}
