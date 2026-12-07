<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\ReadQuestion;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use Carbon\CarbonImmutable;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Contracts\QuestionTargetHandler;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionResolver;
use Domain\Questions\Support\ShownQuestion;

/**
 * Only the question's sender and its target read it.
 */
final readonly class ReadQuestionHandler extends QuestionCommandHandler implements QuestionTargetHandler
{
    /**
     * @param  QuestionResolver<Question>  $question
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Load('answerNotice')]
        private QuestionResolver $question,

    ) {}

    /**
     * @throws QuestionRefused
     */
    public function handle(ReadQuestionCommand $command): ShownQuestion
    {
        $reader = $command->actor();
        $question = $this->question->resolve();

        if (! $question->sender->isSameAs($reader) && ! $question->target->isSameAs($reader)) {
            throw QuestionRefused::notInvolved($question->id);
        }

        // Only the asker's own read of the answered question counts as the answer reaching it.
        $notice = $question->notice;

        if ($question->sender->isSameAs($reader) && $question->answered_at !== null) {
            $now = CarbonImmutable::now();
            $notice->forAll(static fn (QuestionAnswerNotice $answered) => $answered->markRead($now));
        }

        return $question->shown;
    }
}
