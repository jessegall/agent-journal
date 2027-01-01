<?php

declare(strict_types=1);

namespace Domain\Questions\States;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\State;
use App\Engine\States\StateBuilder;
use App\Engine\States\WakeLine;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\Events\AgentAbilitiesSwitched;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\AnswerUnwritten;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Jobs\WithdrawQuestionNotice;
use Domain\Questions\Models\Question;
use Domain\Questions\Support\AskedQuestionLines;
use Generator;
use Illuminate\Support\Str;

/**
 * Notifies an agent of the questions its child agents ask the user, which it may answer itself, and how they ended.
 * It is told nothing while a user has that switched off.
 */
#[State(AgentActorType::class, 'questions.root', isRoot: true)]
final class QuestionsRootState extends ActorState
{
    public bool $isSwitchedOff = false;

    public function __construct(
        private readonly ActorNameReader $names,
        private readonly StateBuilder $states,
    ) {}

    // ----------[ Events ]----------

    /**
     * Gives the agent the answer to its question, and starts it when it does nothing.
     *
     * @param  AnswerUnwritten  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('actorId')]
    public function onAnswerUnwritten(AnswerUnwritten $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield new WakeLine($event->source, $event->line, writerId: new Some($event->writerId));
        }
    }

    /**
     * Notifies the agent of the question at once, which also starts it when it rests.
     *
     * @param  QuestionCreated  $event
     * @return Generator<mixed, WakeLine>
     */
    #[ForActor('parentActorId')]
    public function onQuestionCreated(QuestionCreated $event): Generator
    {
        if ($event->parentActorId->isSameAs(new Some($this->actorId)) && ! $this->isSwitchedOff) {
            yield from AskedQuestionLines::linesFor($this->names, $event->questionId);
        }
    }

    /**
     * Takes back the notices once a user switches them off, and hands the open questions over once they are on again.
     *
     * @param  AgentAbilitiesSwitched  $event
     * @return Generator<mixed, WakeLine|WithdrawQuestionNotice>
     */
    #[ForActor('actorId')]
    public function onAgentAbilitiesSwitched(AgentAbilitiesSwitched $event): Generator
    {
        if ($event->actorId !== $this->actorId) {
            return;
        }

        $isSwitchedOff = ! $event->answersChildQuestions;

        if ($isSwitchedOff === $this->isSwitchedOff) {
            return;
        }

        $this->isSwitchedOff = $isSwitchedOff;

        $open = Question::query()->askedBelow($this->actorId)->open()->inPartsById();

        foreach ($open->chunk(500) as $questions) {
            if ($isSwitchedOff) {
                $questionId = $questions->map(static fn (Question $question): string => $question->id)->collect()->values()->all();

                yield new WithdrawQuestionNotice($questionId, $this->actorId);

                continue;
            }

            $names = $this->names->namesOfOwners($questions->collect());

            foreach ($questions as $question) {
                yield AskedQuestionLines::lineFor($question->asResource(), $question->choices, $names[$question->actor_id]);
            }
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
        if (! $this->isAnswering($event->parentActorId)) {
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
     * Gives the parent the new words of an open question, or takes it back once it is cancelled; the agent that asked is
     * notified when somebody else cancels it.
     *
     * @param  QuestionUpdated  $event
     * @return Generator<mixed, ActorState|WakeLine|WithdrawQuestionNotice>
     */
    #[ForActor('askerAndParentIds')]
    public function onQuestionUpdated(QuestionUpdated $event): Generator
    {
        if ($event->actorId === $this->actorId) {
            yield from $this->linesForAsker($event);

            return;
        }

        if (! $this->isAnsweringOpen($event)) {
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
            yield from AskedQuestionLines::linesFor($this->names, $event->questionId);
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
        if (! $this->isAnsweringOpen($event)) {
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
     * Whether the agent above the one that asked is this one, and it answers.
     *
     * @param  Option<string>  $parentActorId
     * @return bool
     */
    private function isAnswering(Option $parentActorId = new None()): bool
    {
        return $parentActorId->isSameAs(new Some($this->actorId)) && ! $this->isSwitchedOff;
    }

    /**
     * Whether this agent answers the question that was open.
     */
    private function isAnsweringOpen(QuestionUpdated|QuestionDeleted $event): bool
    {
        return $event->wasOpen && $this->isAnswering($event->parentActorId);
    }

    /**
     * The line that wakes the agent that asked, once somebody else cancelled its open question; none otherwise.
     *
     * @param  QuestionUpdated  $event
     * @return Generator<mixed, WakeLine>
     */
    private function linesForAsker(QuestionUpdated $event): Generator
    {
        $isOwnChange = $event->changedByActorId === $this->actorId;

        if ($isOwnChange || ! $event->wasOpen || $event->status->isNot(QuestionStatus::Withdrawn)) {
            return;
        }

        foreach (Question::findById($event->questionId) as $question) {
            $record = RecordReference::to(Question::class, $question->id);

            yield WakeLine::about($record, self::promptOfWithdrawal($question, $event->reason));
        }
    }

    /**
     * That the question the agent asked was cancelled, with the reason when one was given.
     *
     * @param  Question  $question
     * @param  Option<string>  $reason
     * @return string
     */
    private static function promptOfWithdrawal(Question $question, Option $reason = new None()): string
    {
        $values = [
            'number' => $question->number,
            'title' => $question->title,
        ];

        foreach ($reason as $why) {
            return __('questions.prompts.own_withdrawn_reason_line', [
                ...$values,
                'reason' => $why,
            ]);
        }

        return __('questions.prompts.own_withdrawn_line', $values);
    }

    /**
     * The line about the question, which waits for the agent's next tool.
     */
    private function newsOf(string $questionId, string $line): ActorState
    {
        return $this->states->build(QuestionNewsState::class, ['lines' => [$questionId => $line]], $this->actorId);
    }
}
