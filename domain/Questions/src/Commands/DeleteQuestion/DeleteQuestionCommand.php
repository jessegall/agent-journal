<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeleteQuestion;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Models\Question;

/**
 * Deletes a question.
 *
 * @extends QuestionCommand<null>
 */
#[PageCommand(PageAccess::Everyone, PageOutcome::List)]
final readonly class DeleteQuestionCommand extends QuestionCommand
{
    public function __construct(
        #[Target(Question::class)]
        public string $questionId,
    ) {}
}
