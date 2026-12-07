<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\DeliverWaitingQuestionAnswers;

use App\Actors\Contracts\AgentTextRenderer;
use App\Agents\Commands\NotifyAgent\NotifyAgentCommand;
use App\Agents\Dtos\AgentText;
use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Child;
use App\Bus\Enums\CommandEntry;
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
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(Question::class, [
    new PredicateScope('acrossProjects'),
    new PredicateScope('withWaitingAnswer', new Bind('recipient'), DeliverWaitingQuestionAnswersCommand::BATCH),
])]

// ----------[ Attributes ]----------

#[Atomic]
#[RunContext(CommandEntry::EngineCleanup, 'deliver waiting question answers')]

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

        private AgentTextRenderer $texts,
        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, NotifyAgentCommand, mixed, int>
     */
    public function handle(DeliverWaitingQuestionAnswersCommand $command): Generator
    {
        $waiting = $this->questions->resolve();

        foreach ($waiting->flatMap(self::undeliveredNotice(...)) as $notice) {
            $text = $this->answeredText($notice);

            $isDelivered = yield from Child::result(new NotifyAgentCommand($notice->recipient_id, $notice->delivery_key, $text));

            $this->markDelivered($notice, $isDelivered);
        }

        return $waiting->count();
    }

    /**
     * The question's answer notice while it is not delivered yet, as a list of none or one.
     *
     * @return list<QuestionAnswerNotice>
     */
    private static function undeliveredNotice(Question $question): array
    {
        $undelivered = $question->notice->filterNot(self::isDelivered(...));

        return iterator_to_array($undelivered, false);
    }

    private static function isDelivered(QuestionAnswerNotice $notice): bool
    {
        return $notice->delivered_at !== null;
    }

    /**
     * The notice that notifies the agent its question was answered.
     */
    private function answeredText(QuestionAnswerNotice $notice): string
    {
        return $this->texts->render(AgentText::of('core.questions.answered', ['question' => $notice->question_id]));
    }

    /**
     * Marks the notice delivered when the agent got it.
     */
    private function markDelivered(QuestionAnswerNotice $notice, bool $isDelivered): void
    {
        if ($isDelivered) {
            $notice->markDelivered($this->clock->now());
        }
    }
}
