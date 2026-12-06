<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverWaitingQuestionAnswers;

use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionResolver;
use Domain\Questions\Resolvers\Scopes\WaitingAnswerNoticeScope;
use Domain\Questions\Support\AnswerNoticeSender;
use Illuminate\Support\Collection;

// ----------[ Resolver Scopes ]----------

#[Scoped(Question::class, [new WaitingAnswerNoticeScope('recipient')])]

final readonly class DeliverWaitingQuestionAnswersHandler extends QuestionCommandHandler
{
    /**
     * @param  QuestionResolver<Collection<int, Question>>  $questions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION), Lock, Load('answerNotice')]
        private QuestionResolver $questions,

        // ----------[ Dependencies ]----------

        private AnswerNoticeSender $notices,

    ) {}

    public function handle(DeliverWaitingQuestionAnswersCommand $command): int
    {
        $waiting = $this->questions->resolve();

        foreach ($waiting as $question) {
            $question->notice()->forAll($this->deliver(...));
        }

        return $waiting->count();
    }

    private function deliver(QuestionAnswerNotice $notice): void
    {
        if ($notice->delivered_at === null) {
            $this->notices->deliver($notice);
        }
    }
}
