<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Events\DriverRunEnded;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Dto\MessageBatch;
use Domain\Core\Agents\Messages\MessageTextWriter;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\MessageFilters;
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
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): Generator
    {
        $messageIds = $this->pendingIds();

        if ($messageIds !== []) {
            $written = $this->written($messageIds);

            yield new ContextLine(self::textAfter(__('agents.prompts.message_while_working'), $written));
            yield new OnDelivery(fn (): Generator => $this->read($written->versions));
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
        $messageIds = $this->pendingIds();

        if ($messageIds !== []) {
            $written = $this->written($messageIds);
            $reason = StateResponse::deny(self::textAfter(__('agents.prompts.message_at_a_stop'), $written));

            yield $reason;
            yield new OnDelivery(fn (): Generator => $this->read($written->versions), Option::fromValue($reason));
        }
    }

    // ----------[ Events ]----------

    /**
     * Lets go of a message that was deleted.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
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
    #[ForActor('actorId')]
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
     * The messages the agent has not read yet that are still there, oldest first; none once it left the inbox. On a busy
     * machine a message can be read before it is put in this state, and no later reading would take it out again.
     *
     * @return list<string>
     */
    private function pendingIds(): array
    {
        $numbers = $this->numbers;

        asort($numbers);

        $messageIds = array_map(strval(...), array_keys($numbers));
        $reader = $this->actors->actorOf($this->actorId);
        $filters = MessageFilters::inInbox($this->inboxId)->forActor($reader)->unreadBy($reader)->only($messageIds);

        return $this->inboxes->messageHeaders($filters)->keys()->values()->all();
    }

    /**
     * The messages as the agent reads them.
     *
     * @param  list<string>  $messageIds
     * @return MessageBatch
     */
    private function written(array $messageIds): MessageBatch
    {
        return $this->writer->textsOf($this->inboxId, $messageIds, $this->actors->actorOf($this->actorId));
    }

    /**
     * The messages after their opening line.
     */
    private static function textAfter(string $opening, MessageBatch $written): string
    {
        return implode("\n\n", [$opening, $written->text]);
    }

    /**
     * Records that the agent read the messages it was given.
     *
     * @param  array<string, int>  $versions
     * @return Generator<mixed, ReadShownMessagesCommand>
     */
    private function read(array $versions): Generator
    {
        yield new ReadShownMessagesCommand([$this->inboxId], $versions);
    }

    /**
     * Lets go of the message of a message the agent read.
     */
    private function forgetMessage(string $messageId): void
    {
        unset($this->numbers[$messageId]);
    }
}
