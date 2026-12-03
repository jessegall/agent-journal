<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Commands\ShareClosingWords\ShareClosingWordsCommand;
use App\Agents\Data\AgentText;
use App\Agents\Dtos\TaggedReply;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Inboxes\Events\InboxLeft;
use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\Messages\Models\MessageHandling;
use App\States\Attributes\StateType;
use App\States\Concerns\ToolBudgetDecisions;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\Data\ReplyBudget;
use App\States\Data\StackTarget;
use App\States\Decisions\Decision;
use App\States\References\SubjectReference;
use App\States\StartPayloads\ReplyMessageStart;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;
use Generator;

/**
 * An agent that read one message and has not answered it. It notifies the agent to reply, or to react with an emoji when
 * the replies it saw already say it all; once the budget is spent it refuses every tool but the journal's and reads
 * until the agent answers. Its agent's reply or reaction targeting the message finishes it.
 */
#[StateType('core.messages.answer', schemaVersion: 1)]
final class ReplyMessageState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    use ToolBudgetDecisions;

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
        return $this->mustActNow() ? $this->actNowText() : $this->replyText();
    }

    // ----------[ Lifecycle ]----------

    public function onEnter(): void
    {
        $grant = MessageHandling::findLockedOfReader($this->messageId, ActorReference::forAgent($this->agentId));

        if ($grant !== null && $grant->delivered_at === null) {
            $grant->markDelivered(CarbonImmutable::now());
        }
    }

    // ----------[ Hooks ]----------

    /**
     * A stop passes once the message is replied to, right after a refused stop, or when its closing words reply to this
     * message by tag. Tagged closing words are sent before any refusal, so a stop refused for another message never
     * loses them; a repeat of the same reply is dropped by the share.
     *
     * @return Generator<int, ShareClosingWordsCommand|Decision>
     */
    public function onStopRequested(StopRequested $input): Generator
    {
        $closingWords = $input->stop->closingWords;

        if (TaggedReply::isWrittenIn($closingWords)) {
            $stack = new StackTarget($input->hook->agentId, $input->hook->sessionId);

            yield new ShareClosingWordsCommand($stack, $closingWords);
        }

        $isTaggedReply = TaggedReply::isWrittenTo($closingWords, $this->inboxId, $this->messageNumber);

        if ($this->isReplied || $input->stop->isAfterRefusedStop || $isTaggedReply) {
            yield Decision::delegate();

            return;
        }

        yield Decision::deny($this->actNowText());
    }

    public function onToolFinished(ToolFinished $input): Decision
    {
        $this->toolUses++;

        return Decision::delegate();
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
    private function replyWhen(bool $isAboutThisMessage, ActorReference $actor): void
    {
        if ($isAboutThisMessage && $this->isOwnAgent($actor)) {
            $this->isReplied = true;
        }
    }

    private function isOwnAgent(ActorReference $actor): bool
    {
        return $actor->isAgentOf($this->agentId);
    }

    private function mustActNow(): bool
    {
        return ! $this->isReplied && $this->budget->leftAfter($this->toolUses) === 0;
    }

    private function replyText(): AgentText
    {
        return AgentText::of('core.messages.reply', [
            'message' => $this->messageNumber,
            'inbox' => $this->inboxId,
            'left' => $this->budget->leftAfter($this->toolUses),
        ]);
    }

    private function actNowText(): AgentText
    {
        return AgentText::of('core.messages.answer_now', [
            'message' => $this->messageNumber,
            'inbox' => $this->inboxId,
        ]);
    }
}
