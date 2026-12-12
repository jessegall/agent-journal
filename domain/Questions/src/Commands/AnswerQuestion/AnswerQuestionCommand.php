<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Engine\Bus\Attributes\Target;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Models\Question;

/**
 * Answers an open question, which ends it.
 */
final readonly class AnswerQuestionCommand extends QuestionCommand
{
    public function __construct(
        #[Target(Question::class)]
        public string $questionId,
        public AnswerQuestionData $data,
    ) {}
}
