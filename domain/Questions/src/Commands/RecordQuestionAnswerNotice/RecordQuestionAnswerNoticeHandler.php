<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\RecordQuestionAnswerNotice;

use App\Actors\Enums\ActorAbility;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionAnswerNoticeResolver;
use Domain\Questions\Resolvers\QuestionResolver;
use Domain\Questions\Resolvers\Scopes\QuestionScope;
use PhpOption\Option;

/**
 * An answer to an agent's question keeps the agent's notice beside it, so the answer never stands without it; an
 * answer to anyone else needs none.
 */
#[Scoped(Question::class, [new IdScope(new EntryValue('command.questionId'))])]
#[Scoped(QuestionAnswerNotice::class, [new QuestionScope(new EntryValue('command.questionId'))])]
final readonly class RecordQuestionAnswerNoticeHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<Question> & RecordResolver<Question>  $question
     * @param  QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>  $answerNotice
     */
    public function __construct(
        private QuestionResolver&RecordResolver $question,
        private QuestionAnswerNoticeResolver&OptionResolver $answerNotice,
    ) {}

    public function handle(RecordQuestionAnswerNoticeCommand $command): void
    {
        $question = $this->question->resolve();
        $sender = $question->sender;

        $written = $this->answerNotice->resolve();

        if (ActorAbility::WorksInSessions->isHeldBy($sender) && $written->isEmpty()) {
            QuestionAnswerNotice::create($question, $sender);
        }
    }
}
