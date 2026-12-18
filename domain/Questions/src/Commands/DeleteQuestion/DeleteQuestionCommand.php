<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeleteQuestion;

use App\Engine\Bus\Attributes\Target;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Models\Question;

/**
 * Deletes a question.
 *
 * @extends QuestionCommand<null>
 */
final readonly class DeleteQuestionCommand extends QuestionCommand
{
    public function __construct(
        #[Target(Question::class)]
        public string $questionId,
    ) {}
}
