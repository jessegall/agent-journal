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
use Domain\Chat\Broadcasts\ChatAgentBarShown;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Support\ChatAgentBarReader;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ChatAgentTurnReader;
use Domain\Chat\Support\ChatMemberCache;
use Domain\Chat\Support\ChatViewerReader;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends the current turn to the viewers of its chat when it starts, stops or ends, and when its agent begins or finishes
 * a tool; with its end also what the bar says of the agent at rest.
 */
#[DisplayOnly]
final readonly class ShowAgentTurn implements NewestDisplay
{
    public function __construct(
        private ChatAgentTurnReader $turns,
        private ChatViewerReader $viewers,
        private ChatMemberCache $members,
        private ChatAgentBarReader $bars,
        private ChatAgentReader $chatAgents,
        private InboxesApi $inboxes,
        private Dispatcher $events,
    ) {}

    /**
     * Sends the turn as the chat reads it on a visit. The end of the run lets go of the members kept while it worked.
     */
    public function handle(DriverRunShownEvent|AgentStartEvent $event): void
    {
        if (self::shownBy($event)->isEmpty()) {
            return;
        }

        foreach (self::inboxIdOf($event) as $inboxId) {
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
        if ($call->isNativeLifecycle()) {
            return $call->changesTurn;
        }

        return $call->changesWhatShows || self::isOwnToolUse($call);
    }

    /**
     * Whether the agent itself begins or finishes a tool.
     */
    private static function isOwnToolUse(HookCalled $call): bool
    {
        return ! $call->isNativeTool && ($call->isToolRequest() || $call->isToolFinish());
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
    private function showIn(string $inboxId, DriverRunShownEvent|AgentStartEvent $event): void
    {
        $viewerIds = $this->viewers->idsOf($inboxId, $event->actorId);

        if ($viewerIds === []) {
            return;
        }

        if ($event instanceof HookCalled && self::isOwnToolUse($event)) {
            $turn = $this->turns->turnUsingToolsIn($inboxId);
        } else {
            $turn = $this->turns->turnIn($inboxId);
        }

        // The bar goes first, so what it says of an agent at rest is right the moment the turn leaves it.
        if ($event instanceof DriverRunShownEvent && $turn->isOver()) {
            $this->showBarIn($inboxId, $viewerIds);
        }

        $this->events->dispatch(new ChatAgentTurnShown($viewerIds, InboxSubject::of($inboxId), $turn));
    }

    /**
     * Sends the viewers of the chat its bar as it is now.
     *
     * @param  string  $inboxId
     * @param  list<string>  $viewerIds
     */
    private function showBarIn(string $inboxId, array $viewerIds): void
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);

        foreach ($this->inboxes->findFirst($filters) as $inbox) {
            $bar = $this->bars->barOf($inbox, $this->chatAgents->agentOf($inbox));

            $this->events->dispatch(new ChatAgentBarShown($viewerIds, InboxSubject::of($inboxId), $bar));
        }
    }
}
