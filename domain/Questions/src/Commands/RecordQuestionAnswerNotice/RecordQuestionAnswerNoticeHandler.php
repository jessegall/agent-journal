<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\RecordQuestionAnswerNotice;

use App\Actors\Enums\ActorAbility;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionAnswerNoticeResolver;
use Domain\Questions\Resolvers\QuestionResolver;

/**
 * An answer to an agent's question keeps the agent's notice beside it, so the answer never stands without it; an
 * answer to anyone else needs none.
 */
final readonly class RecordQuestionAnswerNoticeHandler extends QuestionCommandHandler
{
    public function __construct(
        #[Resolver]
        private QuestionResolver $questionResolver,
        #[Resolver]
        private QuestionAnswerNoticeResolver $questionAnswerNoticeResolver,
    ) {}

    public function handle(RecordQuestionAnswerNoticeCommand $command): void
    {
        $question = $this->questionResolver->oneById($command->questionId)->resolve();
        $sender = $question->sender;

        $written = $this->questionAnswerNoticeResolver->forQuestion($question)->optional()->resolve();

        if (ActorAbility::WorksInSessions->isHeldBy($sender) && $written->isEmpty()) {
            QuestionAnswerNotice::create($question, $sender);
        }
    }
}
