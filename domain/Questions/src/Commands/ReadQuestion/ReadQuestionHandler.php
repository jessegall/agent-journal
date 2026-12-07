<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\ReadQuestion;

use App\Actors\ActorReference;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Contracts\QuestionTargetHandler;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionResolver;
use Domain\Questions\Support\ShownQuestion;

// ----------[ Scopes ]----------

#[Scoped(Question::class, new PredicateScope('involving', new Bind('actor')))]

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

        // Only the asker's own read of the answered question counts as the answer reaching it.
        $notice = $question->notice;

        if (self::hasAskerReadAnswer($question, $reader)) {
            $now = CarbonImmutable::now();

            $notice->forAll(static fn (QuestionAnswerNotice $answered) => $answered->markRead($now));
        }

        return $question->shown;
    }

    private static function hasAskerReadAnswer(Question $question, ActorReference $reader): bool
    {
        return $question->sender->isSameAs($reader) && $question->answered_at !== null;
    }
}
