<?php

declare(strict_types=1);

namespace Domain\Questions\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\StateBuilder;
use Domain\Core\Agents\AgentActorType;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Jobs\HandQuestionToParent;
use Domain\Questions\Jobs\WithdrawQuestionNotice;
use Domain\Questions\Models\Question;
use Generator;
use Illuminate\Support\Str;

/**
 * Notifies an agent of the questions its child agents ask the user, which it may answer itself, and how they ended.
 */
#[State(AgentActorType::class, 'questions.root', isRoot: true)]
final class QuestionsRootState extends ActorState
{
    public function __construct(
        private readonly ActorNameReader $names,
        private readonly StateBuilder $states,
    ) {}

    // ----------[ Events ]----------

    /**
     * Notifies the agent of the question at once, which also starts it when it rests.
     *
     * @param  QuestionCreated  $event
     * @return Generator<mixed, HandQuestionToParent>
     */
    #[ForActor('parentActorId')]
    public function onQuestionCreated(QuestionCreated $event): Generator
    {
        if ($event->parentActorId->isSameAs(new Some($this->actorId))) {
            yield new HandQuestionToParent($event->questionId, $this->actorId);
        }
    }

    /**
     * Takes the question back and says how it was answered.
     *
     * @param  QuestionAnswered  $event
     * @return Generator<mixed, ActorState|WithdrawQuestionNotice>
     */
    #[ForActor('parentActorId')]
    public function onQuestionAnswered(QuestionAnswered $event): Generator
    {
        if (! $event->parentActorId->isSameAs(new Some($this->actorId))) {
            return;
        }

        yield new WithdrawQuestionNotice($event->questionId, $this->actorId);

        foreach (Question::findById($event->questionId) as $question) {
            foreach ($question->answer as $answer) {
                yield $this->newsOf($question->id, __('questions.prompts.answered_line', [
                    'number' => $question->number,
                    'title' => $question->title,
                    'name' => $this->names->nameOf($event->origin->actorId),
                    'answer' => Str::squish($answer),
                ]));
            }
        }
    }

    /**
     * Gives the agent the new words of an open question, or takes it back once it is cancelled.
     *
     * @param  QuestionUpdated  $event
     * @return Generator<mixed, ActorState|HandQuestionToParent|WithdrawQuestionNotice>
     */
    #[ForActor('parentActorId')]
    public function onQuestionUpdated(QuestionUpdated $event): Generator
    {
        if (! $event->parentActorId->isSameAs(new Some($this->actorId)) || ! $event->wasOpen) {
            return;
        }

        $isOwnChange = $event->changedByActorId === $this->actorId;

        if ($event->status->is(QuestionStatus::Withdrawn)) {
            yield new WithdrawQuestionNotice($event->questionId, $this->actorId);

            foreach (Question::findById($event->questionId) as $question) {
                if (! $isOwnChange) {
                    yield $this->newsOf($question->id, __('questions.prompts.withdrawn_line', [
                        'number' => $question->number,
                        'title' => $question->title,
                    ]));
                }
            }

            return;
        }

        if ($event->status->is(QuestionStatus::Open) && $event->isReworded && ! $isOwnChange) {
            yield new HandQuestionToParent($event->questionId, $this->actorId);
        }
    }

    /**
     * Takes back an open question that was deleted and says so.
     *
     * @param  QuestionDeleted  $event
     * @return Generator<mixed, ActorState|WithdrawQuestionNotice>
     */
    #[ForActor('parentActorId')]
    public function onQuestionDeleted(QuestionDeleted $event): Generator
    {
        if (! $event->parentActorId->isSameAs(new Some($this->actorId)) || ! $event->wasOpen) {
            return;
        }

        yield new WithdrawQuestionNotice($event->questionId, $this->actorId);

        yield $this->newsOf($event->questionId, __('questions.prompts.deleted_line', [
            'number' => $event->number,
            'title' => $event->title,
        ]));
    }

    // ----------[ Internals ]----------

    /**
     * The line about the question, which waits for the agent's next tool.
     */
    private function newsOf(string $questionId, string $line): ActorState
    {
        return $this->states->build(QuestionNewsState::class, ['lines' => [$questionId => $line]], $this->actorId);
    }
}
