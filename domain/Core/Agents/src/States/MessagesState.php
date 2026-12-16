<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Turns\InboxSubject;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\InboxesApi;
use Generator;

/**
 * Gives a working agent the messages written in the inbox its turn is about, so its reply covers them. A message in
 * another inbox waits for a turn there.
 */
#[State(Actor::class, 'agents.messages')]
final class MessagesState extends ActorState
{
    /**
     * The inbox of each message written during the turn that the agent has not read yet, by the message's id.
     *
     * @var array<string, string>
     */
    public array $inboxIdsByMessage = [];

    public function __construct(
        private readonly DriverRunStore $runs,
        private readonly InboxesApi $inboxes,
        private readonly MessageTextWriter $writer,
        private readonly ActorResolver $actors,
    ) {}

    // ----------[ Hooks ]----------

    /**
     * Gives the agent the messages with the tool it just finished.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if ($this->inboxIdsByMessage === []) {
            return;
        }

        yield new ContextLine($this->textAfter(__('agents.states.messages_root.while_working')));

        yield from $this->readMessages();
    }

    /**
     * Keeps the agent working on messages that came in after its last tool.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|ReadMessageCommand>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->inboxIdsByMessage === []) {
            return;
        }

        yield StateResponse::deny($this->textAfter(__('agents.states.messages_root.at_a_stop')));

        yield from $this->readMessages();
    }

    // ----------[ Events ]----------

    /**
     * Keeps a message another actor wrote in the inbox the agent's running turn is about.
     *
     * @param  MessageCreated  $event
     * @return iterable<never>
     */
    public function onMessageCreated(MessageCreated $event): iterable
    {
        if ($this->isForRunningTurn($event)) {
            $this->inboxIdsByMessage[$event->messageId] = $event->inboxId;
        }

        return [];
    }

    /**
     * Lets go of a message the agent read.
     *
     * @param  MessageRead  $event
     * @return iterable<never>
     */
    public function onMessageRead(MessageRead $event): iterable
    {
        if ($this->isSelfRead($event)) {
            unset($this->inboxIdsByMessage[$event->messageId]);
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Whether another actor wrote the message in the inbox the agent's running turn is about.
     */
    private function isForRunningTurn(MessageCreated $event): bool
    {
        return $event->writerId !== $this->actorId && $this->worksIn($event->inboxId);
    }

    /**
     * Whether the agent itself read the message.
     */
    private function isSelfRead(MessageRead $event): bool
    {
        return $event->readerId === $this->actorId;
    }

    /**
     * Whether the agent runs a turn about the inbox now.
     */
    private function worksIn(string $inboxId): bool
    {
        $subject = InboxSubject::of($inboxId);
        $run = $this->runs->openRunOfActor($this->actorId);

        return $run->filter(static fn (DriverRun $open): bool => $open->subject === $subject)->isDefined();
    }

    /**
     * The messages as the agent reads them, oldest first, after what it has to do with them.
     */
    private function textAfter(string $opening): string
    {
        $messages = [];

        foreach ($this->messageIdsByInbox() as $inboxId => $messageIds) {
            foreach ($this->inboxes->messagesOf($inboxId, $messageIds) as $message) {
                $messages[$message->id] = $message;
            }
        }

        $ordered = [];

        foreach (array_keys($this->inboxIdsByMessage) as $messageId) {
            $ordered[] = $messages[$messageId];
        }

        $reader = $this->actors->actorOf($this->actorId);

        return implode("\n\n", [$opening, $this->writer->textsOf($ordered, $reader)]);
    }

    /**
     * The ids of the messages of each inbox, in the order the agent reads them.
     *
     * @return array<string, list<string>>
     */
    private function messageIdsByInbox(): array
    {
        $grouped = [];

        foreach ($this->inboxIdsByMessage as $messageId => $inboxId) {
            $grouped[$inboxId][] = (string) $messageId;
        }

        return $grouped;
    }

    /**
     * Records the agent as the reader of each message, so none of them starts a turn.
     *
     * @return Generator<mixed, ReadMessageCommand>
     */
    private function readMessages(): Generator
    {
        foreach ($this->inboxIdsByMessage as $messageId => $inboxId) {
            yield new ReadMessageCommand($inboxId, $messageId);
        }
    }
}
