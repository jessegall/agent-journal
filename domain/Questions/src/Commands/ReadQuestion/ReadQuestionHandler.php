<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\ReadQuestion;

use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Carbon\CarbonImmutable;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionAnswerNoticeResolver;
use Domain\Questions\Resolvers\QuestionResolver;
use Domain\Questions\Resolvers\Scopes\QuestionScope;
use Domain\Questions\Support\ShownQuestion;
use PhpOption\Option;

/**
 * Only the question's sender and its target read it.
 */
#[Scoped(QuestionAnswerNotice::class, [new QuestionScope(new EntryValue('command.questionId'))])]
#[Scoped(Question::class, [new IdScope(new EntryValue('command.questionId'))])]
final readonly class ReadQuestionHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<Question> & RecordResolver<Question>  $question
     * @param  QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>> & OptionResolver<QuestionAnswerNotice>  $answerNotice
     */
    public function __construct(
        private QuestionAnswerNoticeResolver&OptionResolver $answerNotice,
        private QuestionResolver&RecordResolver $question,
    ) {}

    /**
     * @throws QuestionRefused
     */
    public function handle(ReadQuestionCommand $command): ShownQuestion
    {
        $reader = $command->dispatchedBy();
        $question = $this->question->resolve();

        if (! $question->sender->isSameAs($reader) && ! $question->target->isSameAs($reader)) {
            throw QuestionRefused::notInvolved($question->id);
        }

        // Only the asker's own read of the answered question counts as the answer reaching it.
        $notice = $this->answerNotice->resolve();

        if ($question->sender->isSameAs($reader) && $question->answered_at !== null) {
            $now = CarbonImmutable::now();
            $notice->forAll(static fn (QuestionAnswerNotice $answered) => $answered->markRead($now));
        }

        return $question->shown;
    }
}
