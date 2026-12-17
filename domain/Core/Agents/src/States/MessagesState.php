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
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Agents\Jobs\ReplyToMessage;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Events\InboxDeleted;
use Domain\Core\Inboxes\Events\InboxMemberRemoved;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Models\Message;
use Generator;
use PhpOption\Option;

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
        private readonly ReplyTriggerResolver $triggers,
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
        $messages = $this->pendingMessages();

        if ($messages === []) {
            return;
        }

        yield new ContextLine($this->textAfter(__('agents.states.messages_root.while_working'), $messages));

        yield from $this->readMessages($messages);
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
        $messages = $this->pendingMessages();

        if ($messages === []) {
            return;
        }

        yield StateResponse::deny($this->textAfter(__('agents.states.messages_root.at_a_stop'), $messages));

        yield from $this->readMessages($messages);
    }

    // ----------[ Events ]----------

    /**
     * Keeps a message another actor wrote in the inbox the agent's running turn is about, and queues the agent's reply
     * to a message a user wrote in one of its inboxes.
     *
     * @param  MessageCreated  $event
     * @return Generator<mixed, ReplyToMessage>
     */
    public function onMessageCreated(MessageCreated $event): Generator
    {
        if ($this->isForRunningTurn($event)) {
            $this->inboxIdsByMessage[$event->messageId] = $event->inboxId;
        }

        if ($this->isAskedToReply($event)) {
            yield new ReplyToMessage($this->actorId, $event->inboxId, $event->messageId);
        }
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

    /**
     * Lets go of a message that was deleted.
     *
     * @param  MessageDeleted  $event
     * @return iterable<never>
     */
    public function onMessageDeleted(MessageDeleted $event): iterable
    {
        unset($this->inboxIdsByMessage[$event->messageId]);

        return [];
    }

    /**
     * Lets go of the messages of an inbox that was deleted.
     *
     * @param  InboxDeleted  $event
     * @return iterable<never>
     */
    public function onInboxDeleted(InboxDeleted $event): iterable
    {
        $this->forgetInbox($event->inboxId);

        return [];
    }

    /**
     * Lets go of the messages of an inbox the agent left.
     *
     * @param  InboxMemberRemoved  $event
     * @return iterable<never>
     */
    public function onInboxMemberRemoved(InboxMemberRemoved $event): iterable
    {
        if ($event->memberId === $this->actorId) {
            $this->forgetInbox($event->inboxId);
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Lets go of every message kept of the inbox.
     */
    private function forgetInbox(string $inboxId): void
    {
        $this->inboxIdsByMessage = array_diff($this->inboxIdsByMessage, [$inboxId]);
    }

    /**
     * Whether another actor wrote the message in the inbox the agent's running turn is about.
     */
    private function isForRunningTurn(MessageCreated $event): bool
    {
        return $event->writerId !== $this->actorId && $this->worksIn($event->inboxId);
    }

    /**
     * Whether a user wrote the message in an inbox the agent is a member of, which the agent answers.
     */
    private function isAskedToReply(MessageCreated $event): bool
    {
        if ($event->writerId === $this->actorId) {
            return false;
        }

        $memberIds = $this->inboxes->memberIdsOf($event->inboxId);

        return in_array($this->actorId, $memberIds, true) && $this->triggers->isTriggeredBy($event->writerId);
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
     * The kept messages that are still there in an inbox the agent is a member of, oldest first.
     *
     * @return list<Message>
     */
    private function pendingMessages(): array
    {
        $reader = $this->actors->actorOf($this->actorId);
        $found = [];

        foreach ($this->messageIdsByInbox() as $inboxId => $messageIds) {
            foreach ($this->inboxes->memberInboxOf($reader, $inboxId) as $inbox) {
                foreach ($this->inboxes->messagesOf($inbox->id, $messageIds) as $message) {
                    $found[$message->id] = $message;
                }
            }
        }

        $ordered = [];

        foreach (array_keys($this->inboxIdsByMessage) as $messageId) {
            foreach (Option::fromArraysValue($found, $messageId) as $message) {
                $ordered[] = $message;
            }
        }

        return $ordered;
    }

    /**
     * The messages as the agent reads them, after what it has to do with them.
     *
     * @param  string  $opening
     * @param  list<Message>  $messages
     * @return string
     */
    private function textAfter(string $opening, array $messages): string
    {
        $reader = $this->actors->actorOf($this->actorId);

        return implode("\n\n", [$opening, $this->writer->textsOf($messages)]);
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
     * @param  list<Message>  $messages
     * @return Generator<mixed, ReadMessageCommand>
     */
    private function readMessages(array $messages): Generator
    {
        foreach ($messages as $message) {
            yield new ReadMessageCommand($message->inbox_id, $message->id);
        }
    }
}
