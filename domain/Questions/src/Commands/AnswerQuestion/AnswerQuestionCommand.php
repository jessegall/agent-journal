<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AnswerQuestion;

use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Answers a question asked of the actor in hand, once.
 *
 * The answer depends on the sender's membership in the question's inbox, read without locking the member.
 *
 * @extends Command<null>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
final readonly class AnswerQuestionCommand extends Command
{
    public function __construct(
        public string $questionId,
        #[Required]
        public string $answer,
    ) {}
}
