<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\CreateQuestion;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Data\CreateQuestionData;

/**
 * Creates a question with the next question number.
 */
final readonly class CreateQuestionCommand extends QuestionCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateQuestionData $data,
    ) {}
}
