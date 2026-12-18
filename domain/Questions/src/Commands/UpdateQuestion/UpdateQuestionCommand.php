<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\UpdateQuestion;

use App\Engine\Bus\Attributes\Target;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;

/**
 * Changes a question.
 *
 * @extends QuestionCommand<QuestionResource>
 */
final readonly class UpdateQuestionCommand extends QuestionCommand
{
    public function __construct(
        #[Target(Question::class)]
        public string $questionId,
        public UpdateQuestionData $data,
    ) {}
}
