<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\CreateQuestion;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Resources\QuestionResource;

/**
 * Creates a question with the next question number.
 *
 * @extends QuestionCommand<QuestionResource>
 */
#[Atomic]
final readonly class CreateQuestionCommand extends QuestionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateQuestionData $data,
    ) {}
}
