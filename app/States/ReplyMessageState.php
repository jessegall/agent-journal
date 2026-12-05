<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\ActorReference;
use App\Agents\Commands\ShareClosingWords\ShareClosingWordsCommand;
use App\Agents\Data\AgentText;
use App\Agents\Dtos\TaggedReply;
use App\Agents\Inputs\SkillLoaded;
use App\Agents\Inputs\StopRequested;
use App\Agents\Inputs\ToolFinished;
use App\Inboxes\Events\InboxLeft;
use App\Messages\Commands\RecordReplyDelivery\RecordReplyDeliveryCommand;
use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\Skills\Commands\RecordSkillRead\RecordSkillReadCommand;
use App\States\Attributes\StateType;
use App\States\Behaviors\PreventsToolUse;
use App\States\Behaviors\RefusesStop;
use App\States\Contracts\ConversationFrame;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\RecordsWorkAcceptance;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\Data\FactAddress;
use App\States\Data\ReplyBudget;
use App\States\Data\StackTarget;
use App\States\Decisions\Decision;
use App\States\References\SubjectReference;
use App\States\StartPayloads\ReplyMessageStart;
use App\Support\Data\RecordIdentity;
use Generator;

/**
 * An agent that read one message and has not answered it. It notifies the agent to reply, or to react with an emoji when
 * the replies it saw already say it all; once the budget is spent it refuses every tool but the journal's and reads
 * until the agent answers. Its agent's reply or reaction targeting the message finishes it.
 */
#[StateType('core.messages.answer', schemaVersion: 1)]
final class ReplyMessageState extends AgentState implements ConversationFrame, DurableState, FinishingState, InstructingState, RecordsWorkAcceptance, SubjectState, UniqueSubjectState, WaitingState
{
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

    public function behaviors(): array
    {
        return [
            new PreventsToolUse($this->toolsRemaining(...), $this->actNowText(...), PreventsToolUse::isReadOnly(...)),
            new RefusesStop($this->actNowText(), $this->releasesStop(...)),
        ];
    }

    /**
     * The agent itself in this inbox: where what it does while this frame is on its stack is addressed.
     */
    public function conversationAddress(): FactAddress
    {
        return FactAddress::agentIn($this->agentId, $this->inboxId);
    }

    public function onWorkAccepted(): RecordReplyDeliveryCommand
    {
        $reader = ActorReference::forAgent($this->agentId);

        return new RecordReplyDeliveryCommand($this->messageId, $reader);
    }

    // ----------[ Hooks ]----------

    /**
     * Tagged closing words are shared before a sibling receiver decides whether the stop may go through.
     *
     * @return Generator<int, ShareClosingWordsCommand>
     */
    public function onStopRequested(StopRequested $input): Generator
    {
        $closingWords = $input->stop->closingWords;

        if (TaggedReply::isWrittenIn($closingWords)) {
            $stack = new StackTarget($input->hook->agentId, $input->hook->sessionId);

            yield new ShareClosingWordsCommand($stack, $closingWords);
        }
    }

    /**
     * The agent read a skill while working in this inbox: the read is recorded with this conversation as where it came
     * from, and no state below records it again.
     *
     * @return Generator<int, RecordSkillReadCommand|Decision>
     */
    public function onSkillLoaded(SkillLoaded $input): Generator
    {
        $address = $this->conversationAddress();

        yield new RecordSkillReadCommand($input->hook->sessionId, $input->skillKey, $input->evidence, $address);

        yield Decision::allow();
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
    private function replyWhen(bool $isAboutAwaitedMessage, ActorReference $actor): void
    {
        if ($isAboutAwaitedMessage && $this->isOwnAgent($actor)) {
            $this->isReplied = true;
        }
    }

    private function isOwnAgent(ActorReference $actor): bool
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
}
