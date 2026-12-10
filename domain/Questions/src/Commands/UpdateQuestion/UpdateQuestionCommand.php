<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\UpdateQuestion;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Models\Question;

/**
 * Changes a question.
 */
final readonly class UpdateQuestionCommand extends QuestionCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Question::class)]
        public string $questionId,
        public UpdateQuestionData $data,
    ) {}
}
