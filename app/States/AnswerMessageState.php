<?php

declare(strict_types=1);

namespace App\States;

use App\Agents\Data\AgentText;
use App\Inboxes\Events\InboxLeft;
use App\Messages\Events\MessageSent;
use App\Messages\Models\Message;
use App\States\Attributes\StateType;
use App\States\Concerns\ToolBudgetDecisions;
use App\States\Contracts\Work\DurableState;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\Data\AnswerBudget;
use App\States\References\SubjectReference;
use App\States\StartPayloads\AnswerMessageStart;
use App\Support\ActorReference;
use App\Support\Decisions\Decision;
use App\Support\Inputs\StopRequested;
use App\Support\Inputs\ToolFinished;
use App\Support\RecordIdentity;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An agent that read one message and has not answered it. It notifies the agent to reply, or to react with an emoji when
 * the replies it saw already say it all; once the budget is spent it refuses every tool but the journal's and reads
 * until the agent answers. Its agent's reply or reaction targeting the message finishes it.
 */
#[StateType('core.messages.answer', schemaVersion: 1)]
final class AnswerMessageState extends AgentState implements DurableState, FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    use ToolBudgetDecisions;

    private bool $isAnswered = false;

    private int $toolUses = 0;

    private readonly string $messageId;

    private readonly int $messageNumber;

    private readonly string $inboxId;

    private readonly string $agentId;

    public function __construct(AnswerMessageStart $start, private readonly AnswerBudget $budget)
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
        return $this->isAnswered;
    }

    public function isWaitingOnAgent(): bool
    {
        return ! $this->isAnswered;
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some($this->mustActNow() ? $this->actNowText() : $this->replyText());
    }

    // ----------[ Hooks ]----------

    public function onStopRequested(StopRequested $input): Decision
    {
        if ($this->isAnswered || $input->stop->isAfterRefusedStop) {
            return Decision::delegate();
        }

        return Decision::deny($this->actNowText());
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
        $this->answerWhen($event->targetMessageId === $this->messageId, $event->sender);
    }

    /**
     * The agent left the inbox: nothing there is its to answer any more.
     */
    public function onInboxLeft(InboxLeft $event): void
    {
        $this->answerWhen($event->inboxId === $this->inboxId, $event->actor);
    }

    // ----------[ Internals ]----------

    /**
     * Marks the message answered when the event is about it and comes from this state's own agent.
     */
    private function answerWhen(bool $isAboutThisMessage, ActorReference $actor): void
    {
        if ($isAboutThisMessage && $this->isOwnAgent($actor)) {
            $this->isAnswered = true;
        }
    }

    private function isOwnAgent(ActorReference $actor): bool
    {
        return $actor->isAgent() && $actor->id === $this->agentId;
    }

    private function mustActNow(): bool
    {
        return ! $this->isAnswered && $this->budget->leftAfter($this->toolUses) === 0;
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
