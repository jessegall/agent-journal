<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\RecordQuestionAnswerNotice;

use App\Actors\Enums\ActorAbility;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionAnswerNoticeResolver;
use Domain\Questions\Resolvers\QuestionResolver;
use Domain\Questions\Resolvers\Scopes\QuestionScope;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(Question::class, [
    new IdScope(new EntryValue('command.questionId')),
])]

#[Scoped(QuestionAnswerNotice::class, [
    new QuestionScope(new EntryValue('command.questionId')),
])]

// ----------[ Class ]----------

/**
 * An answer to an agent's question keeps the agent's notice beside it, so the answer never stands without it; an
 * answer to anyone else needs none.
 */
final readonly class RecordQuestionAnswerNoticeHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<Question>  $question
     * @param  QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>>  $notice
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private QuestionResolver $question,

        #[ResolvesAs(ModelResolver::OPTION)]
        private QuestionAnswerNoticeResolver $notice,

    ) {}

    public function handle(RecordQuestionAnswerNoticeCommand $command): void
    {
        $question = $this->question->resolve();
        $sender = $question->sender;

        $written = $this->notice->resolve();

        if (ActorAbility::WorksInSessions->isHeldBy($sender) && $written->isEmpty()) {
            QuestionAnswerNotice::create($question, $sender);
        }
    }
}
