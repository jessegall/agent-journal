<?php

declare(strict_types=1);

namespace Domain\JournalLinks\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunStarted;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Contracts\StateBuilder;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Events\MessageReopened;
use Domain\Core\Inboxes\MessageFilters;
use Domain\Core\Inboxes\MessageHeaders;
use Domain\JournalLinks\Models\JournalLink;
use Domain\JournalLinks\Support\LinkedJournalsCache;
use Generator;

/**
 * Starts the hold of a chat with another journal when a turn of the agent about it begins, and when words from outside
 * reach the agent.
 */
#[State(AgentActorType::class, 'journal_links.root', isRoot: true)]
final class JournalLinksRootState extends ActorState
{
    public function __construct(
        private readonly StateBuilder $states,
        private readonly LinkedJournalsCache $links,
        private readonly InboxesApi $inboxes,
        private readonly ActorOriginReader $origins,
        private readonly ActorNameReader $names,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Holds the agent before it reads a prompt with a message that someone from outside wrote.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ActorState>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        $messageIds = MessageTextWriter::messageIdsIn((string) $call->promptText());

        if ($messageIds !== [] && $this->links->isAnyLinked()) {
            yield from $this->holdsFor(MessageFilters::all()->only($messageIds));
        }
    }

    // ----------[ Events ]----------

    /**
     * Holds a turn about a shared chat to that chat.
     *
     * @param  DriverRunStarted  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('actorId')]
    public function onDriverRunStarted(DriverRunStarted $event): Generator
    {
        if ($event->actorId !== $this->actorId || ! $this->links->isAnyLinked()) {
            return;
        }

        foreach (InboxSubject::inboxIdOf($event->subject) as $inboxId) {
            if (JournalLink::query()->forInbox($inboxId)->exists()) {
                yield $this->states->build(OutsiderTurnState::class, ['inboxId' => $inboxId], $this->actorId);
            }
        }
    }

    /**
     * Holds the agent once it got a message that someone from outside wrote.
     *
     * @param  MessageRead  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('readerId')]
    public function onMessageRead(MessageRead $event): Generator
    {
        if ($event->readerId !== $this->actorId || ! $this->links->isAnyLinked()) {
            return;
        }

        yield from $this->holdsFor(MessageFilters::inInbox($event->inboxId)->only($event->messageId));
    }

    /**
     * Holds the agent once it opened again a message that someone from outside wrote.
     *
     * @param  MessageReopened  $event
     * @return Generator<mixed, ActorState>
     */
    #[ForActor('outsideWordsReaderIds')]
    public function onMessageReopened(MessageReopened $event): Generator
    {
        if ($event->readerId === $this->actorId && $this->links->isAnyLinked()) {
            yield from $this->holdsFor(MessageFilters::inInbox($event->inboxId)->only($event->messageId));
        }
    }

    // ----------[ Internals ]----------

    /**
     * The number of the newest message in the chat.
     */
    private function newestNumberIn(string $inboxId): int
    {
        $filters = MessageFilters::inInbox($inboxId)->last(1);

        return (int) $this->inboxes->findMessages($filters, new MessageHeaders())->max('number');
    }

    /**
     * The hold for each of the messages that someone from outside wrote.
     *
     * @param  MessageFilters  $filters
     * @return Generator<mixed, ActorState>
     */
    private function holdsFor(MessageFilters $filters): Generator
    {
        foreach ($this->inboxes->findMessages($filters, new MessageHeaders()) as $message) {
            if ($this->origins->originsOf([$message->actorId]) === []) {
                continue;
            }

            yield $this->states->build(OutsiderTurnState::class, [
                'inboxId' => $message->inboxId,
                'isHeld' => true,
                'outsideNumbers' => [$message->number],
                'lastNumber' => new Some($this->newestNumberIn($message->inboxId)),
                'writerNames' => [$this->names->nameOf($message->actorId)],
            ], $this->actorId);
        }
    }
}
