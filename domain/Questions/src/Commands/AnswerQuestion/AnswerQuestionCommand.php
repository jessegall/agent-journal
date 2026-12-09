<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Questions\Policies\QuestionPolicy;
use Domain\Questions\QuestionCommand;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Answers a question asked of the actor in hand, once. The answer depends on the sender's membership in the question's
 * inbox, read without locking the member.
 *
 * @extends QuestionCommand<null>
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(AnswerQuestionHandler::class)]
#[Authorize(QuestionPolicy::class, AccessType::AnswerQuestion)]
final readonly class AnswerQuestionCommand extends QuestionCommand
{
    public function __construct(
        public string $questionId,
        #[Required]
        public string $answer,
    ) {}
}
