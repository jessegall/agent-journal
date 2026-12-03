<?php

declare(strict_types=1);

namespace Domain\Questions\Support\States;

use App\Agents\Data\AgentText;
use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\Events\Event;
use App\States\Contracts\Work\FinishingState;
use App\States\Contracts\Work\InstructingState;
use App\States\Contracts\Work\SubjectState;
use App\States\Contracts\Work\UniqueSubjectState;
use App\States\Contracts\Work\WaitingState;
use App\States\References\SubjectReference;
use App\Support\Data\RecordIdentity;
use Domain\Questions\Events\QuestionAnswerRead;
use Domain\Questions\Events\QuestionEvent;
use Domain\Questions\Models\Question;
use Domain\Questions\Support\States\StartPayloads\QuestionAnswerStart;
use PhpOption\Option;
use PhpOption\Some;

/**
 * An answer to the agent's question that the agent has not read yet: it keeps asking the agent to read it, across a
 * lost wake and a new session, and ends only when the agent itself read the answered question.
 */
#[StateType('questions.await_answer', schemaVersion: 1)]
final class AwaitQuestionAnswerState extends AgentState implements FinishingState, InstructingState, SubjectState, UniqueSubjectState, WaitingState
{
    private bool $isRead = false;

    private readonly string $questionId;

    public function __construct(QuestionAnswerStart $start)
    {
        $this->questionId = $start->questionId;
    }

    public function subject(): SubjectReference
    {
        return new SubjectReference($this->questionId, 0);
    }

    public function stateSubject(): RecordIdentity
    {
        return new RecordIdentity(Question::linkType(), $this->questionId);
    }

    public function isFinished(): bool
    {
        return $this->isRead;
    }

    public function isWaitingOnAgent(): bool
    {
        return ! $this->isRead;
    }

    /**
     * @return Option<AgentText>
     */
    public function instruction(): Option
    {
        return new Some(AgentText::of('core.questions.answered', ['question' => $this->questionId]));
    }

    public function listensTo(Event $event): bool
    {
        return ! $event instanceof QuestionEvent || $event->questionId === $this->questionId;
    }

    // ----------[ Events ]----------

    public function onQuestionAnswerRead(QuestionAnswerRead $event): void
    {
        $this->isRead = true;
    }
}
