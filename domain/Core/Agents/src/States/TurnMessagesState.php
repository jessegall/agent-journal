<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Actors\Models\Actor;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Inboxes\Commands\ReadMessages\ReadMessagesCommand;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\MessageResource;
use Generator;
use Override;

/**
 * Gives a working agent the messages written in the inbox of its running turn, at its next tool or when it wants to
 * stop, so its reply covers them.
 */
#[State(Actor::class, 'agents.turn_messages', uniqueBy: new Some(['inboxId']))]
final class TurnMessagesState extends ActorState
{
    use ForgetsLeftInboxes;
    use ForgetsReadMessages;

    /**
     * The inbox of the running turn.
     */
    public string $inboxId;

    /**
     * The number of each message the agent has not been given yet, by the message's id.
     *
     * @var array<string, int>
     */
    public array $numbers = [];

    public function __construct(
        private readonly InboxesApi $inboxes,
        private readonly MessageTextWriter $writer,
        private readonly ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->numbers += $incoming->numbers;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->numbers === [];
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the agent the messages with the tool it just finished.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ReadMessagesCommand>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        $messages = $this->pendingMessages();

        if ($messages !== []) {
            yield new ContextLine($this->textAfter(__('agents.states.turn_messages.while_working'), $messages));
            yield from $this->read($messages);
        }
    }

    /**
     * Keeps the agent working on messages that came in after its last tool, and records them read only when that refusal
     * is the answer the agent is shown.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        $messages = $this->pendingMessages();

        if ($messages !== []) {
            $reason = StateResponse::deny($this->textAfter(__('agents.states.turn_messages.at_a_stop'), $messages));

            yield $reason;
            yield new OnDelivery(fn (): Generator => $this->read($messages), Option::fromValue($reason));
        }
    }

    // ----------[ Events ]----------

    /**
     * Lets go of a message that was deleted.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    public function onMessageDeleted(MessageDeleted $event): array
    {
        unset($this->numbers[$event->messageId]);

        return [];
    }

    /**
     * Lets go of every message once the agent's run ended; a message it did not read waits for its next turn.
     *
     * @param  DriverRunEnded  $event
     * @return list<never>
     */
    public function onDriverRunEnded(DriverRunEnded $event): array
    {
        if ($event->actorId === $this->actorId) {
            $this->numbers = [];
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Lets go of every message when the inbox is the one of the turn.
     */
    private function forgetInbox(string $inboxId): void
    {
        if ($inboxId === $this->inboxId) {
            $this->numbers = [];
        }
    }

    /**
     * The messages the agent has not been given yet that are still there, oldest first; none once it left the inbox.
     *
     * @return list<MessageResource>
     */
    private function pendingMessages(): array
    {
        $reader = $this->actors->actorOf($this->actorId);
        $numbers = $this->numbers;

        asort($numbers);

        $messageIds = array_map(strval(...), array_keys($numbers));

        foreach ($this->inboxes->memberInboxOf($reader, $this->inboxId) as $inbox) {
            return $this->inboxes->messagesOf($inbox->id, $messageIds);
        }

        return [];
    }

    /**
     * The opening line and the messages, as the agent reads them.
     *
     * @param  string  $opening
     * @param  list<MessageResource>  $messages
     * @return string
     */
    private function textAfter(string $opening, array $messages): string
    {
        $reader = $this->actors->actorOf($this->actorId);

        return implode("\n\n", [$opening, $this->writer->textsOf($this->inboxId, $messages, $reader)]);
    }

    /**
     * Records that the agent read the messages it was given.
     *
     * @param  list<MessageResource>  $messages
     * @return Generator<mixed, ReadMessagesCommand>
     */
    private function read(array $messages): Generator
    {
        $messageIds = array_map(static fn (MessageResource $message): string => $message->id, $messages);

        yield new ReadMessagesCommand($this->inboxId, $messageIds);
    }

    /**
     * Lets go of the message of a message the agent read.
     */
    private function forgetMessage(string $messageId): void
    {
        unset($this->numbers[$messageId]);
    }
}
