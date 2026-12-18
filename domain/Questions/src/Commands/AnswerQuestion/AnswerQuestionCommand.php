<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Engine\Bus\Attributes\Target;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;

/**
 * Answers an open question, which ends it.
 *
 * @extends QuestionCommand<QuestionResource>
 */
final readonly class AnswerQuestionCommand extends QuestionCommand
{
    public function __construct(
        #[Target(Question::class)]
        public string $questionId,
        public AnswerQuestionData $data,
    ) {}
}
