<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\RecordQuestionAnswerNotice;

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

/**
 * An answer to an agent's question keeps the agent's notice beside it, so the answer never stands without it; an
 * answer to anyone else needs none.
 */
final readonly class RecordQuestionAnswerNoticeHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<mixed> & RecordResolver<Question>  $question
     * @param  QuestionAnswerNoticeResolver<mixed> & OptionResolver<QuestionAnswerNotice>  $answerNotice
     */
    public function __construct(
        #[Scoped([new IdScope(new EntryValue('command.questionId'))])]
        private QuestionResolver&RecordResolver $question,
        #[Scoped([new QuestionScope(new EntryValue('command.questionId'))])]
        private QuestionAnswerNoticeResolver&OptionResolver $answerNotice,
    ) {}

    public function handle(RecordQuestionAnswerNoticeCommand $command): void
    {
        $question = $this->question->resolve();
        $sender = $question->sender;

        $written = $this->answerNotice->resolve();

        if ($sender->isAgent() && $written->isEmpty()) {
            QuestionAnswerNotice::create($question, $sender);
        }
    }
}
