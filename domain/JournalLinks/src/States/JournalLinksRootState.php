<?php

declare(strict_types=1);

namespace Domain\JournalLinks\States;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\StaleAfter;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\JournalLinks\Events\JournalLinkEvent;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Domain\JournalLinks\Support\OnlyTalk;
use Generator;
use Override;

/**
 * Holds an agent to talking in a chat with another journal, unless its user lets it work there: in each turn about that
 * chat, and in a terminal for the turn in which it read a message of it.
 */
#[StaleAfter(JournalLinkEvent::class)]
#[State(AgentActorType::class, 'journal_links.root', isRoot: true)]
final class JournalLinksRootState extends ActorState implements ToolRuleSource
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly DriverRunStore $runs,
        private readonly LinkedJournalsCache $links,
        private readonly OnlyTalk $onlyTalk,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): array
    {
        return $this->inboxOfTurn()->map($this->onlyTalk->rulesIn(...))->getOrElse([]);
    }

    // ----------[ Events ]----------

    /**
     * Holds the rest of a turn about something else once the agent read a message of such a chat in it.
     *
     * @param  MessageRead  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('readerId')]
    public function onMessageRead(MessageRead $event): Generator
    {
        if ($event->readerId !== $this->actorId || ! $this->onlyTalk->holdsIn($event->inboxId)) {
            return;
        }

        if ($this->inboxOfTurn()->select($event->inboxId)->isEmpty()) {
            yield $this->states->build(OutsiderTurnState::class, ['inboxId' => $event->inboxId], $this->actorId);
        }
    }

    // ----------[ Internals ]----------

    /**
     * The inbox the agent's running turn is about; none for any other work, and while no chat is shared.
     *
     * @return Option<string>
     */
    private function inboxOfTurn(): Option
    {
        if (! $this->links->isAnyLinked()) {
            return new None();
        }

        return $this->runs->findFirst(DriverRunFilters::byActors($this->actorId)->open())
            ->flatMap(static fn (DriverRunContract $run): Option => InboxSubject::inboxIdOf($run->subject));
    }
}
