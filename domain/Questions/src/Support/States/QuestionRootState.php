<?php

declare(strict_types=1);

namespace Domain\Questions\Support\States;

use App\States\AgentState;
use App\States\Attributes\StateType;
use App\States\Contracts\StateBuilder;
use App\States\SessionRootState;
use App\States\StartPayloads\SessionStart;
use Domain\Questions\Events\QuestionAnswerNoticeWritten;
use Domain\Questions\Support\States\StartPayloads\QuestionAnswerStart;
use Generator;

/**
 * @deprecated
 */
#[StateType('questions.root', schemaVersion: 1)]
final class QuestionRootState extends SessionRootState
{
    public function __construct(SessionStart $start, private readonly StateBuilder $states)
    {
        parent::__construct($start);
    }

    /**
     * @return Generator<int, AgentState>
     */
    public function onQuestionAnswerNoticeWritten(QuestionAnswerNoticeWritten $event): Generator
    {
        if ($event->recipient->isAgentOf($this->target->agentId)) {
            yield $this->states->make(new QuestionAnswerStart($event->questionId));
        }
    }
}
