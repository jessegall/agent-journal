<?php

declare(strict_types=1);

namespace App\Deprecated\States;

use App\Deprecated\Actors\ActorReference;
use App\Agents\Commands\DeliverClosingWords\DeliverClosingWordsCommand;
use App\Agents\Dtos\AgentText;
use App\Agents\Dtos\TaggedReply;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Inboxes\Events\InboxLeft;
use App\Messages\Commands\RecordReplyDelivery\RecordReplyDeliveryCommand;
use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\Deprecated\States\Attributes\StateType;
use App\Deprecated\States\Behaviors\PreventsToolUse;
use App\Deprecated\States\Behaviors\RefusesStop;
use App\Deprecated\States\Concerns\AddressesWorkInbox;
use App\Deprecated\States\Contracts\InboxWorkFrame;
use App\Deprecated\States\Contracts\Work\DurableState;
use App\Deprecated\States\Contracts\Work\FinishingState;
use App\Deprecated\States\Contracts\Work\InstructingState;
use App\Deprecated\States\Contracts\Work\RecordsWorkAcceptance;
use App\Deprecated\States\Contracts\Work\SubjectState;
use App\Deprecated\States\Contracts\Work\UniqueSubjectState;
use App\Deprecated\States\Contracts\Work\WaitingState;
use App\Deprecated\States\Data\ReplyBudget;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\States\Decisions\StateReplyDecision;
use App\Deprecated\States\References\SubjectReference;
use App\Deprecated\States\StartPayloads\ReplyMessageStart;
use App\Deprecated\Support\Data\RecordIdentity;
use Generator;
use App\Deprecated\States\AgentState;

/**
 * An agent that read one message and has not answered it. It notifies the agent to reply, or to react with an emoji when
 * the replies it saw already say it all; once the budget is spent it refuses every tool but the journal's and reads
 * until the agent answers. Its agent's reply or reaction targeting the message finishes it.
 *
 * @deprecated
 */
#[StateType('core.messages.answer', schemaVersion: 1)]
final class ReplyMessageState extends AgentState implements DurableState, FinishingState, InboxWorkFrame, InstructingState, RecordsWorkAcceptance, SubjectState, UniqueSubjectState, WaitingState
{
    use AddressesWorkInbox;

    private bool $isReplied = false;

    private int $toolUses = 0;

    private readonly string $messageId;

    private readonly int $messageNumber;

    private readonly string $inboxId;

    private readonly string $agentId;

    public function __construct(ReplyMessageStart $start, private readonly ReplyBudget $budget)
    {
        $this->messageId = $start->message->id;
        $this->messageNumber = $start->message->number;
        $this->inboxId = $start->message->inbox_id;
        $this->agentId = $start->agentId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->messageId, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Message::linkType(), $this->messageId);
    }

    public function isFinished(): bool
    {
        return $this->isReplied;
    }

    public function isWaitingOnAgent(): bool
    {
        return ! $this->isReplied;
    }

    public function instruction(): AgentText
    {
        if ($this->mustActNow()) {
            return $this->actNowText();
        }

        return $this->replyText();
    }

    public function behaviours(): array
    {
        return [
            new PreventsToolUse($this->toolsRemaining(...), $this->actNowText(...), PreventsToolUse::isReadOnly(...)),
            new RefusesStop($this->actNowText(), $this->releasesStop(...)),
        ];
    }

    public function onWorkAccepted(): RecordReplyDeliveryCommand
    {
        $reader = ActorReference::forAgent($this->agentId);

        return new RecordReplyDeliveryCommand($this->inboxId, $this->messageId, $reader);
    }

    // ----------[ Hooks ]----------

    /**
     * Tagged closing words are shared before a sibling receiver decides whether the stop may go through.
     *
     * @return Generator<int, DeliverClosingWordsCommand>
     */
    public function onStopRequested(StopRequested $input): Generator
    {
        $closingWords = $input->stop->closingWords;

        if (TaggedReply::isWrittenIn($closingWords)) {
            $stack = new StackTarget($input->hook->agentId, $input->hook->sessionId);

            yield new DeliverClosingWordsCommand($stack, $closingWords);
        }
    }

    public function onToolFinished(ToolFinished $input): StateReplyDecision
    {
        $this->toolUses++;

        return StateReplyDecision::delegate();
    }

    // ----------[ Events ]----------

    /**
     * The agent's reply or reaction to this message answers it.
     */
    public function onMessageSent(MessageSent $event): void
    {
        $this->replyWhen($event->targetMessageId === $this->messageId, $event->sender);
    }

    /**
     * The agent left the inbox: nothing there is its to answer any more.
     */
    public function onInboxLeft(InboxLeft $event): void
    {
        $this->replyWhen($event->inboxId === $this->inboxId, $event->actor);
    }

    // ----------[ Internals ]----------

    /**
     * Marks the message answered when the event is about it and comes from this state's own agent.
     */
    private function replyWhen(bool $isForAwaitedMessage, ActorReference $actor): void
    {
        if ($this->wasReadByAwaitedAgent($isForAwaitedMessage, $actor)) {
            $this->isReplied = true;
        }
    }

    private function isSameAgent(ActorReference $actor): bool
    {
        return $actor->isAgentOf($this->agentId);
    }

    private function releasesStop(StopRequested $input): bool
    {
        return RefusesStop::afterRefusal($input)
            || TaggedReply::isWrittenTo($input->stop->closingWords, $this->inboxId, $this->messageNumber);
    }

    private function toolsRemaining(): int
    {
        return $this->budget->leftAfter($this->toolUses);
    }

    private function mustActNow(): bool
    {
        return ! $this->isReplied && $this->toolsRemaining() === 0;
    }

    private function replyText(): AgentText
    {
        return AgentText::of('core.messages.reply', [
            'message' => $this->messageNumber,
            'inbox' => $this->inboxId,
            'left' => $this->toolsRemaining(),
        ]);
    }

    private function actNowText(): AgentText
    {
        return AgentText::of('core.messages.answer_now', [
            'message' => $this->messageNumber,
            'inbox' => $this->inboxId,
        ]);
    }

    private function wasReadByAwaitedAgent(bool $isForAwaitedMessage, ActorReference $actor): bool
    {
        return $isForAwaitedMessage && $this->isSameAgent($actor);
    }
}
