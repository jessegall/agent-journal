<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\RecordQuestionAnswerNotice;

use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;

/**
 * An answer to an agent's question keeps the agent's notice beside it, so the answer never stands without it; an
 * answer to anyone else needs none.
 */
final readonly class RecordQuestionAnswerNoticeHandler extends QuestionCommandHandler
{
    public function handle(RecordQuestionAnswerNoticeCommand $command): void
    {
        $question = Question::query()->findOrFail($command->questionId);
        $sender = $question->sender;

        if ($sender->isAgent()) {
            QuestionAnswerNotice::create($question, $sender);
        }
    }
}
