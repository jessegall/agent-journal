<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Models\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Behaviours\ToolUseCountdown;
use App\Engine\States\Concerns\CountsToolUses;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolUseCounter;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\States\Concerns\EndsWhenReplied;
use Domain\Core\Agents\States\Contracts\ReplyOwingState;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageReactionAdded;
use Domain\Core\Inboxes\MessageFilters;
use Generator;
use Override;

/**
 * The answer an agent owes to one message, until the agent answers it or reacts to it, or the message or the agent's
 * place in its inbox is gone. A user's message that comes while the agent works has to be answered within a few tool
 * uses and before the agent stops: until then its tools and its stop are refused. Any other is owed until the end of the
 * turn in which the agent took the message, such as the report of a subagent that needs no answer.
 */
#[State(Actor::class, 'agents.reply_to_message', uniqueBy: new Some(['inboxId', 'messageId']))]
final class ReplyToMessageState extends ActorState implements ReplyOwingState, ToolUseCounter
{
    use CountsToolUses;
    use EndsWhenReplied {
        onMessageCreated as private endWhenAnswered;
    }

    /**
     * The tool uses before replying.
     */
    public const string TOOL_USES_BEFORE_REPLYING = 'agents.tool_uses_before_replying';

    /**
     * From how few tool uses left the agent is reminded of them.
     */
    private const int USES_LEFT_TOLD = 2;

    /**
     * The inbox of the message.
     */
    public string $inboxId;

    /**
     * The message the agent owes an answer.
     */
    public string $messageId;

    /**
     * The message's number.
     */
    public int $number = 0;

    /**
     * Whether the answer is no longer owed.
     */
    public bool $isDone = false;

    /**
     * Whether a user wrote the message in the chat while the agent worked, so it is not left for the end of the turn.
     */
    public bool $isUrgent = false;

    /**
     * Whether the agent was shown how to answer; after that it only sees the tool uses it has left.
     */
    public bool $isAnnounced = false;

    /**
     * Whether a later message came in the same inbox: an answer to that one covers this one too, so the agent is
     * reminded of only that one.
     */
    public bool $isFollowed = false;

    /**
     * Whether an answer to a later message covered this one, which the agent still has to be told: a driver can lose the
     * words of a message, and the agent then never knew of it.
     */
    public bool $isCovered = false;

    public function __construct(
        private readonly Settings $settings,
        private readonly InboxesApi $inboxes,
        private readonly ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function behaviours(): array
    {
        $refusal = __('agents.prompts.reply_first', [
            'number' => $this->number,
            'message' => $this->messageId,
        ]);

        return [new ToolUseCountdown($this, $this->limit(), $refusal)];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isDone;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isCounting(): bool
    {
        return $this->isUrgent && $this->isTaken && ! $this->isDone && ! $this->isCovered;
    }

    // ----------[ Lifecycle ]----------

    /**
     * Sees whether the agent took the message before this debt was noted, as that is reported only once.
     *
     * @return list<never>
     */
    #[Override]
    public function onEnter(): array
    {
        $this->isTaken = $this->hasTakenMessage();

        return [];
    }

    // ----------[ Hooks ]----------

    /**
     * Tells the agent once how to answer, and then only when it has two tool uses or fewer left for it. One that a later
     * answer covered is named once, so an agent that never saw it still answers it.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine>
     */
    #[Hook(HookType::ToolFinished, includesSubagents: false)]
    public function onToolFinished(HookCall $call): Generator
    {
        if ($this->isCovered) {
            $this->isDone = true;

            yield new ContextLine(__('agents.prompts.reply_covered', [
                'number' => $this->number,
                'message' => $this->messageId,
            ]));

            return;
        }

        if (! $this->isUrgent || $this->isFollowed) {
            return;
        }

        $usesLeft = max(0, $this->limit() - $this->toolUses);

        $values = [
            'number' => $this->number,
            'message' => $this->messageId,
            'limit' => $this->limit(),
            'left' => $usesLeft,
        ];

        if (! $this->isAnnounced) {
            $this->isAnnounced = true;

            yield new ContextLine(__('agents.prompts.reply_within', $values));

            return;
        }

        if ($usesLeft <= self::USES_LEFT_TOLD) {
            yield new ContextLine(__('agents.prompts.reply_uses_left', $values));
        }
    }

    /**
     * Keeps the agent working while a user's message it got during its turn has no answer; of several only the newest.
     * Any other debt lasts until the end of the turn in which the agent took the message, answered or not.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->isCounting() && ! $this->isFollowed) {
            yield StateResponse::deny(__('agents.prompts.reply_before_stop', [
                'number' => $this->number,
                'message' => $this->messageId,
            ]));
        }

        if (! $this->isUrgent && ! $this->isCovered) {
            yield new OnDelivery($this->endWithTurn(...));
        }
    }

    // ----------[ Events ]----------

    /**
     * Ends the debt with the agent's answer, and leaves the telling to a later message of someone else in the same inbox.
     *
     * @param  MessageCreated  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageCreated(MessageCreated $event): array
    {
        $isLaterMessage = $event->inboxId === $this->inboxId && $event->messageId > $this->messageId;

        if ($isLaterMessage && $event->writerId !== $this->actorId) {
            $this->isFollowed = true;
        }

        $this->endWhenAnswered($event);

        if ($this->isDone && ! $event->repliesToMessageId->filter($this->isOwedMessage(...))->isDefined()) {
            $this->cover();
        }

        return [];
    }

    /**
     * Ends the debt once the agent reacted to the message, or to a later one after it took this one.
     *
     * @param  MessageReactionAdded  $event
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onMessageReactionAdded(MessageReactionAdded $event): array
    {
        if (
            $event->actorId === $this->actorId
            && $event->inboxId === $this->inboxId
            && $this->isAnsweredWith($event->messageId)
        ) {
            $this->isOwedMessage($event->messageId) ? $this->isDone = true : $this->cover();
        }

        return [];
    }

    /**
     * Ends the debt once the message was deleted.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    #[ForActor('memberActorIds')]
    public function onMessageDeleted(MessageDeleted $event): array
    {
        if ($event->messageId === $this->messageId) {
            $this->isDone = true;
        }

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * Ends the debt of a message the agent took, as its turn is over.
     *
     * @return list<never>
     */
    private function endWithTurn(): array
    {
        $this->isDone = $this->hasTakenMessage();

        return [];
    }

    /**
     * Whether the agent took the message, also when it read it before this debt was noted.
     */
    private function hasTakenMessage(): bool
    {
        if ($this->isTaken) {
            return true;
        }

        $reader = $this->actors->actorOf($this->actorId);
        $unread = MessageFilters::inInbox($this->inboxId)->unreadBy($reader)->only($this->messageId);

        return $this->inboxes->messageHeaders($unread)->isEmpty();
    }

    /**
     * Leaves the debt open until the agent was told that its answer to a later message covered this one.
     */
    private function cover(): void
    {
        $this->isDone = false;
        $this->isCovered = true;
    }

    /**
     * The message the agent owes an answer.
     */
    private function owedMessageId(): string
    {
        return $this->messageId;
    }

    /**
     * Whether an answer on purpose to that message is the answer the agent owes: one to this message, or to a later one
     * once the agent took this one, so one answer can cover several messages.
     */
    private function isAnsweredWith(string $messageId): bool
    {
        return $this->isOwedMessage($messageId) || ($this->isTaken && $messageId > $this->messageId);
    }

    /**
     * How many tools the agent may use before it has to answer.
     */
    private function limit(): int
    {
        return $this->settings->numberOf(self::TOOL_USES_BEFORE_REPLYING);
    }
}
