<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Questions\Commands\QuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;

/**
 * Answers an open question, which ends it.
 *
 * @extends QuestionCommand<QuestionResource>
 */
#[PageCommand]
#[Policy(Question::class, Authorize::Update)]
final readonly class AnswerQuestionCommand extends QuestionCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Question::class)]
        public string $questionId,
        public AnswerQuestionData $data,
    ) {}
}
