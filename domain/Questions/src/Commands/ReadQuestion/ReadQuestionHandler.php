<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\ReadQuestion;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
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

// ----------[ Resolver Scopes ]----------

#[Scoped(QuestionAnswerNotice::class, [new QuestionScope('questionId')])]

/**
 * Only the question's sender and its target read it.
 */
final readonly class ReadQuestionHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionAnswerNoticeResolver<Option<QuestionAnswerNotice>>  $notice
     * @param  QuestionResolver<Question>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private QuestionAnswerNoticeResolver $notice,

        #[Bind]
        private QuestionResolver $question,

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
        $notice = $this->notice->resolve();

        if ($question->sender->isSameAs($reader) && $question->answered_at !== null) {
            $now = CarbonImmutable::now();
            $notice->forAll(static fn (QuestionAnswerNotice $answered) => $answered->markRead($now));
        }

        return $question->shown;
    }
}
