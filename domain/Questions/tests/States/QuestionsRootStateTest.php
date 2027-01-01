<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\States;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\Commands\SwitchAgentAbilities\SwitchAgentAbilitiesCommand;
use Domain\Core\Agents\Data\SwitchAgentAbilitiesData;
use Domain\Core\Agents\Enums\AgentStartStatus;
use Domain\Core\Agents\Events\AgentNoticeHeld;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Agents\Models\AgentStart;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionAnswerer;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\AnswerUnwritten;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;
use Domain\Questions\States\QuestionsRootState;
use Domain\Questions\Tests\Support\SeedsChildQuestions;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(QuestionsRootState::class)]
final class QuestionsRootStateTest extends EngineTestCase
{
    use SeedsChildQuestions;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);

        $this->seedFamily();
    }

    public function test_the_parent_of_who_asks_is_started_and_told_the_whole_question(): void
    {
        $question = $this->askedBy($this->child);

        Queue::assertPushed(StartWithNotice::class, fn (StartWithNotice $job): bool => $job->actorId === $this->parent->actorId);

        $told = $this->toldTo($this->parent);

        $parts = [
            $this->child->name,
            "question {$question->number}: Which database?",
            "We need a store.\nIt has to last.",
            "- Postgres: One more service.\n- SQLite",
            'questions_answer',
            $question->id,
        ];

        foreach ($parts as $part) {
            $this->assertStringContainsString($part, $told);
        }

        $this->assertStringNotContainsString($question->id, $this->toldTo($this->parent));
    }

    public function test_only_the_direct_parent_is_told(): void
    {
        $grandchild = $this->childOf($this->child);

        $question = $this->askedBy($grandchild);

        $this->assertStringContainsString($question->id, $this->toldTo($this->child));
        $this->assertStringNotContainsString($question->id, $this->toldTo($this->parent));
    }

    public function test_a_question_of_an_agent_without_a_parent_tells_nobody(): void
    {
        $question = $this->askedBy($this->parent);

        Queue::assertNotPushed(StartWithNotice::class);

        $this->assertStringNotContainsString($question->id, $this->toldTo($this->child));
        $this->assertStringNotContainsString($question->id, $this->toldTo($this->parent));
    }

    public function test_an_answer_of_the_user_takes_the_notice_back_and_says_so_in_one_line(): void
    {
        $question = $this->askedBy($this->child);

        $this->answer($question, "Postgres,\nfor now.");

        $told = $this->toldTo($this->parent);
        $line = "Question {$question->number}, Which database?, was answered by {$this->user->name()}: Postgres, for now.";

        $this->assertStringContainsString($line, $told);
        $this->assertStringNotContainsString('questions_answer', $told);
        $this->assertStringNotContainsString($line, $this->toldTo($this->parent));
    }

    public function test_the_agent_that_asked_is_told_why_somebody_else_withdrew_its_question(): void
    {
        $question = $this->askedBy($this->child);
        $data = UpdateQuestionData::new(status: QuestionStatus::Withdrawn, reason: 'The ticket is closed.');

        $this->asActor($this->user, fn () => $this->dispatch(new UpdateQuestionCommand($question->id, $data)));

        $this->assertStringContainsString('no answer comes. Reason: The ticket is closed.', $this->toldTo($this->child));
    }

    public function test_only_a_user_answers_a_question_for_a_user_however_far_below_it_was_asked(): void
    {
        $grandchild = $this->childOf($this->child);
        $stranger = $this->agentActor();

        $question = $this->askedForUserBy($grandchild);

        $this->assertStringContainsString('Only the user can answer it', $this->toldTo($this->child));

        foreach ([$this->child, $this->parent, $grandchild, $stranger] as $agent) {
            $this->assertThrows(
                fn () => $this->asActor($agent, fn () => $this->answer($question, 'Yes.')),
                QuestionRefused::class,
            );
        }

        $reworded = UpdateQuestionData::new(title: 'Another one?');
        $withdrawn = UpdateQuestionData::new(status: QuestionStatus::Withdrawn);

        foreach ([[$this->child, $withdrawn], [$grandchild, $reworded]] as [$agent, $data]) {
            $this->assertThrows(
                fn () => $this->asActor($agent, fn () => $this->dispatch(new UpdateQuestionCommand($question->id, $data))),
                QuestionRefused::class,
            );
        }

        $answers = [];

        Event::listen(QuestionAnswered::class, static function (QuestionAnswered $event) use (&$answers): void {
            $answers[] = $event->isAnsweredByUser;
        });

        $this->answer($question, 'Yes.');

        $this->assertSame([true], $answers);
    }

    public function test_who_asked_may_withdraw_a_question_for_a_user_which_is_no_answer(): void
    {
        $question = $this->askedForUserBy($this->child);
        $data = UpdateQuestionData::new(status: QuestionStatus::Withdrawn);

        $this->asActor($this->child, fn () => $this->dispatch(new UpdateQuestionCommand($question->id, $data)));

        $this->assertSame(QuestionStatus::Withdrawn, Question::query()->findOrFail($question->id)->status);
    }

    /**
     * A question the actor asks that only a user may answer.
     */
    private function askedForUserBy(Actor $asker): QuestionResource
    {
        $data = CreateQuestionData::new('Release to main?', 'It can not be undone.', answerer: QuestionAnswerer::User);

        return $this->asActor($asker, fn (): QuestionResource => $this->dispatch(new CreateQuestionCommand($data)));
    }

    public function test_an_answer_does_not_start_the_parent(): void
    {
        $question = $this->askedBy($this->child);

        Queue::fake([StartWithNotice::class]);

        $this->answer($question, 'Postgres.');

        Queue::assertNotPushed(StartWithNotice::class, fn (StartWithNotice $job): bool => $job->actorId === $this->parent->actorId);
    }

    public function test_the_parent_that_answers_hears_nothing_back(): void
    {
        $question = $this->askedBy($this->child);

        $this->assertStringContainsString($question->id, $this->toldTo($this->parent));

        $this->asActor($this->parent, fn () => $this->answer($question, 'Postgres.'));

        $told = $this->toldTo($this->parent);

        $this->assertStringNotContainsString($question->id, $told);
        $this->assertStringNotContainsString('Which database?', $told);
    }

    public function test_a_withdrawn_question_leaves_no_notice_behind(): void
    {
        $question = $this->askedBy($this->child);

        $data = UpdateQuestionData::new(status: QuestionStatus::Withdrawn);

        $this->asActor($this->child, fn () => $this->dispatch(new UpdateQuestionCommand($question->id, $data)));

        $told = $this->toldTo($this->parent);

        $this->assertStringContainsString('was withdrawn', $told);
        $this->assertStringNotContainsString($question->id, $told);
    }

    public function test_a_deleted_question_leaves_no_notice_behind(): void
    {
        $question = $this->askedBy($this->child);

        $this->asActor($this->child, fn () => $this->dispatch(new DeleteQuestionCommand($question->id)));

        $told = $this->toldTo($this->parent);

        $this->assertStringContainsString('was deleted', $told);
        $this->assertStringNotContainsString($question->id, $told);
    }

    public function test_a_changed_question_replaces_the_notice_not_shown_yet(): void
    {
        $question = $this->askedBy($this->child);

        $data = UpdateQuestionData::new(title: 'Which store?');

        $this->asActor($this->child, fn () => $this->dispatch(new UpdateQuestionCommand($question->id, $data)));

        $told = $this->toldTo($this->parent);

        $this->assertStringContainsString('Which store?', $told);
        $this->assertStringNotContainsString('Which database?', $told);
    }

    public function test_a_parent_that_is_switched_off_is_told_nothing_and_may_not_answer(): void
    {
        $this->letTheParentAnswer(false);

        Queue::fake([StartWithNotice::class]);

        $question = $this->askedBy($this->child);

        Queue::assertNotPushed(StartWithNotice::class);
        $this->assertStringNotContainsString($question->id, $this->toldTo($this->parent));
        $this->expectException(QuestionRefused::class);

        $this->asActor($this->parent, fn () => $this->answer($question, 'Postgres.'));
    }

    public function test_the_user_still_answers_when_the_parent_is_switched_off(): void
    {
        $this->letTheParentAnswer(false);

        $question = $this->askedBy($this->child);

        $this->answer($question, 'Postgres.');

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'status' => QuestionStatus::Answered,
        ]);

        $this->assertStringNotContainsString('Which database?', $this->toldTo($this->parent));
    }

    public function test_switching_off_takes_the_notice_back_and_switching_on_hands_it_over_again(): void
    {
        $question = $this->askedBy($this->child);

        $this->letTheParentAnswer(false);

        $this->assertStringNotContainsString($question->id, $this->toldTo($this->parent));

        $this->letTheParentAnswer(true);

        $this->assertStringContainsString($question->id, $this->toldTo($this->parent));
    }

    public function test_switching_answers_updates_notices_beyond_twenty_questions(): void
    {
        $questions = [];

        for ($number = 0; $number < 21; $number++) {
            $questions[] = $this->askedBy($this->child);
        }

        $this->letTheParentAnswer(false);

        foreach ($questions as $question) {
            $this->assertStringNotContainsString($question->id, $this->toldTo($this->parent));
        }

        $this->answer($questions[0], 'Postgres.');
        $this->letTheParentAnswer(true);
        $told = $this->toldTo($this->parent);
        $this->assertStringNotContainsString($questions[0]->id, $told);

        foreach (array_slice($questions, 1) as $question) {
            $this->assertStringContainsString($question->id, $told);
        }
    }

    public function test_an_answer_that_stands_in_no_chat_reaches_the_agent(): void
    {
        $actorId = $this->parent->actorId;

        $held = [];

        Event::listen(AgentNoticeHeld::class, static function (AgentNoticeHeld $event) use (&$held): void {
            $held[] = [$event->actorId, $event->text];
        });

        event(new AnswerUnwritten($actorId, 'question:1', 'The line.', $actorId));

        $this->assertContains([$actorId, 'The line.'], $held);
    }

    public function test_an_answer_to_an_idle_agent_shows_its_start_at_once(): void
    {
        $actorId = $this->parent->actorId;

        event(new AnswerUnwritten($actorId, 'question:1', 'The line.', $actorId));

        $start = AgentStart::query()->forActorId($actorId)->sole();

        $this->assertSame(AgentStartStatus::Running, $start->status);
    }

    /**
     * Switches whether the parent answers the questions of the agents it started, as the user.
     */
    private function letTheParentAnswer(bool $isAllowed): void
    {
        $data = SwitchAgentAbilitiesData::new(answersChildQuestions: $isAllowed);

        $this->dispatch(new SwitchAgentAbilitiesCommand($this->parent->id, $data));
    }

    /**
     * @param  QuestionResource  $question
     * @param  string  $answer
     * @return void
     */
    private function answer(QuestionResource $question, string $answer): void
    {
        $this->dispatch(new AnswerQuestionCommand($question->id, AnswerQuestionData::new($answer)));
    }
}
