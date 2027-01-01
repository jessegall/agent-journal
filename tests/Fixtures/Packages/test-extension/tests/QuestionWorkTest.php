<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Core\Agents\Jobs\StartWithNotice;
use Domain\Core\Inboxes\Commands\CreateUpload\CreateUploadCommand;
use Domain\Core\Inboxes\Data\CreateUploadData;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Enums\AnswererType;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Enums\QuestionVerdict;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;
use Domain\Questions\Tests\Support\SeedsChildQuestions;
use Domain\TestExtension\Support\QuestionWork;
use Domain\TestExtension\TestExtensionDomain;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(QuestionWork::class)]
#[RequiresOptionalDomain(QuestionsDomain::class)]
final class QuestionWorkTest extends EngineTestCase
{
    use SeedsChildQuestions;
    use SeedsInbox;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake([StartWithNotice::class]);
    }

    public function test_the_agent_that_asked_and_a_user_close_a_question(): void
    {
        $this->seedFamily();

        $first = $this->askedBy($this->child);
        $second = $this->askedBy($this->child, 'Which queue?');

        $this->asActor($this->child, fn () => $this->app->make(QuestionWork::class)->close($first->id));
        $this->asActor($this->user, fn () => $this->app->make(QuestionWork::class)->close($second->id));

        foreach ([$first, $second] as $question) {
            $this->assertSame(QuestionStatus::Withdrawn, Question::query()->findOrFail($question->id)->status);
        }
    }

    public function test_the_answers_are_read_word_for_word_with_who_gave_them(): void
    {
        $this->seedFamily();

        $first = $this->askedBy($this->child);
        $second = $this->askedBy($this->child, 'Which queue?');

        $this->askedBy($this->child, 'Which cache?');

        $data = AnswerQuestionData::new("Postgres,\nfor now.");

        $this->asActor($this->user, fn () => $this->dispatch(new AnswerQuestionCommand($first->id, $data)));
        $this->asActor($this->parent, fn () => $this->dispatch(new AnswerQuestionCommand($second->id, $data)));

        $work = $this->app->make(QuestionWork::class);
        $answers = $this->asActor($this->user, fn () => $work->answersTo([$this->child->actorId]));

        $this->assertSame([$second->id, $first->id], $answers->keys()->all());
        $this->assertSame("Postgres,\nfor now.", $answers[$first->id]->answer->get());
        $this->assertSame(AnswererType::User, $answers[$first->id]->answeredByType->get());
        $this->assertSame(AnswererType::Agent, $answers[$second->id]->answeredByType->get());
        $this->assertTrue($answers[$first->id]->answeredAt->isDefined());
    }

    #[WritesRecords('No command answers a question without keeping when and by whom, as older versions did.')]
    public function test_a_question_answered_before_the_time_was_kept_reads_without_them(): void
    {
        $this->seedFamily();

        $question = $this->askedBy($this->child);
        $data = AnswerQuestionData::new('Postgres.');

        $this->asActor($this->user, fn () => $this->dispatch(new AnswerQuestionCommand($question->id, $data)));

        Question::query()->whereKey($question->id)->update([
            'answered_at' => null,
            'answered_by_type' => null,
        ]);

        $work = $this->app->make(QuestionWork::class);
        $answers = $this->asActor($this->user, fn () => $work->answersTo([$this->child->actorId]));

        $this->assertSame('Postgres.', $answers[$question->id]->answer->get());
        $this->assertFalse($answers[$question->id]->answeredAt->isDefined());
        $this->assertFalse($answers[$question->id]->answeredByType->isDefined());
    }

    public function test_somebody_who_may_not_read_a_question_gets_no_answer_of_it(): void
    {
        $this->seedFamily();

        $question = $this->askedBy($this->child);
        $data = AnswerQuestionData::new('Postgres.');
        $work = $this->app->make(QuestionWork::class);

        $this->asActor($this->user, fn () => $this->dispatch(new AnswerQuestionCommand($question->id, $data)));

        $stranger = $this->newActor();

        $this->assertTrue($this->asActor($stranger, fn () => $work->answersTo([$this->child->actorId]))->isEmpty());
    }

    public function test_what_was_made_is_asked_about_and_shown_again_after_a_denial(): void
    {
        $this->seedFamily();

        Storage::fake('uploads');

        $file = UploadedFile::fake()->createWithContent('plan.txt', 'Read me');
        $chat = $this->openInbox('Design', [$this->user]);
        $work = $this->app->make(QuestionWork::class);

        $this->asActor($this->user, function () use ($chat, $file, $work): void {
            $upload = $this->dispatch(new CreateUploadCommand($chat->id, CreateUploadData::new($file)));
            $questionId = $work->review('Use this plan?', "upload:{$upload->id}", 'Plan');
            $data = AnswerQuestionData::new('Too long.', QuestionVerdict::Denied, 1);

            $this->dispatch(new AnswerQuestionCommand($questionId, $data));

            $work->reviewAgain($questionId, "upload:{$upload->id}", 'Shorter plan');

            $question = Question::query()->findOrFail($questionId);

            $this->assertSame(QuestionStatus::Open, $question->status);
            $this->assertSame(2, $question->version);
        });
    }

    public function test_another_agent_is_refused_and_the_question_stays_open(): void
    {
        $this->seedFamily();

        $question = $this->askedBy($this->child);
        $work = $this->app->make(QuestionWork::class);

        $this->assertThrows(
            fn () => $this->asActor($this->parent, fn () => $work->close($question->id)),
            QuestionRefused::class,
        );

        $this->assertSame(QuestionStatus::Open, Question::query()->findOrFail($question->id)->status);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
