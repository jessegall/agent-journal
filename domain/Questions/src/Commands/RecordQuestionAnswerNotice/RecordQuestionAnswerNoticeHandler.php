<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\RecordQuestionAnswerNotice;

use App\Actors\ActorReference;
use App\Actors\Enums\ActorAbility;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Contracts\QuestionTargetHandler;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionResolver;
use PhpOption\Option;

/**
 * An answer to an agent's question keeps the agent's notice beside it, so the answer never stands without it; an
 * answer to anyone else needs none.
 *
 * @deprecated
 */
final readonly class RecordQuestionAnswerNoticeHandler extends QuestionCommandHandler implements QuestionTargetHandler
{
    /**
     * @param  QuestionResolver<Question>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('answerNotice')]
        private QuestionResolver $question,

    ) {}

    public function handle(RecordQuestionAnswerNoticeCommand $command): void
    {
        $question = $this->question->byId($command->questionId)->resolve();

        $sender = $question->sender;
        $written = $question->notice;

        if ($this->needsAnswerNotice($sender, $written)) {
            $question->createQuestionAnswerNotice($sender);
        }
    }

    /**
     * @param  Option<QuestionAnswerNotice>  $written
     */
    private function needsAnswerNotice(ActorReference $sender, Option $written): bool
    {
        return ActorAbility::WorksInSessions->isHeldBy($sender) && $written->isEmpty();
    }
}
