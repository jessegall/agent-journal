<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverWaitingQuestionAnswers;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Contracts\AgentNoticeSender;
use App\Agents\Dtos\AgentText;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Time\Contracts\ServerClock;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\Question;
use Domain\Questions\Models\QuestionAnswerNotice;
use Domain\Questions\Resolvers\QuestionResolver;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(Question::class, [
    new PredicateScope('acrossProjects'),
    new PredicateScope('withWaitingAnswer', new Bind('recipient'), DeliverWaitingQuestionAnswersCommand::BATCH),
])]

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

        private AgentNoticeSender $agents,
        private AgentTextRenderer $texts,
        private ServerClock $clock,

    ) {}

    public function handle(DeliverWaitingQuestionAnswersCommand $command): int
    {
        $waiting = $this->questions->resolve();

        foreach ($waiting as $question) {
            $question->notice->forAll($this->deliver(...));
        }

        return $waiting->count();
    }

    /**
     * Notifies the agent once that its question was answered, and marks the notice delivered when the agent got it.
     */
    private function deliver(QuestionAnswerNotice $notice): void
    {
        if ($notice->delivered_at !== null) {
            return;
        }

        $answered = AgentText::of('core.questions.answered', ['question' => $notice->question_id]);
        $text = $this->texts->render($answered);

        if ($this->agents->notify($notice->recipient_id, $text, $notice->delivery_key)) {
            $notice->markDelivered($this->clock->now());
        }
    }
}
