<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeleteQuestion;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Models\Question;

/**
 * Deletes a question.
 *
 * @extends QuestionCommand<null>
 */
#[PageCommand(outcome: PageOutcome::List)]
#[Policy(Question::class, Authorize::Delete)]
final readonly class DeleteQuestionCommand extends QuestionCommand
{
    public function __construct(
        #[Target(Question::class)]
        public string $questionId,
    ) {}
}
