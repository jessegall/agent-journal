<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Enums\QuestionVerdict;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;
use Domain\Questions\Tests\Support\QuestionAssertableJournal;
use Domain\Questions\Tests\Support\SeedsQuestions;
use Domain\Questions\Tests\Support\SeedsShownQuestions;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AnswerQuestionCommand::class)]
final class AnswerQuestionTest extends EngineTestCase
{
    use AutomatesChats;
    use RecordsNativeChildren;
    use SeedsQuestions;
    use SeedsShownQuestions;

    public function test_the_answer_ends_the_question(): void
    {
        $question = $this->question();

        $this->journal->dispatched([
            $this->answer($question, ' Postgres. '),
        ], function (QuestionAssertableJournal $journal) use ($question): void {
            $journal->assertQuestionWasAnswered($question->id, 'Postgres.')
                ->assertRaised(QuestionAnswered::class, times: 1);
        });

        $this->assertDatabaseCount('automation_runs', 0);
    }

    public function test_a_question_that_ended_takes_no_second_answer(): void
    {
        $question = $this->question();

        $this->dispatch($this->answer($question, 'Postgres.'));

        $this->assertThrows(
            fn () => $this->dispatch($this->answer($question, 'SQLite.')),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.ended',
        );
    }

    public function test_a_late_answer_from_a_page_is_refused_without_a_notice(): void
    {
        $question = $this->question();

        $this->dispatch($this->answer($question, 'Postgres.'));

        $this->withExceptionHandling();

        $this->post(ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id), ['answer' => 'SQLite.'])
            ->assertSessionHasErrors(QuestionRefused::CLOSED_FIELD)
            ->assertSessionDoesntHaveErrors('form');
    }

    public function test_an_answer_without_a_word_is_refused(): void
    {
        $question = $this->question();

        $this->assertThrows(fn () => $this->dispatch($this->answer($question, '  ')), ValidationException::class);
    }

    public function test_what_is_shown_is_denied_only_with_a_reason_and_for_the_version_looked_at(): void
    {
        $question = $this->shownQuestion($this->picture());

        $refusals = [
            'question.without_version' => AnswerQuestionData::new(verdict: QuestionVerdict::Accepted),
            'question.without_verdict' => AnswerQuestionData::new('Nice.', version: 1),
            'question.without_reason' => AnswerQuestionData::new(verdict: QuestionVerdict::Denied, version: 1),
            'question.newer_version' => AnswerQuestionData::new(verdict: QuestionVerdict::Accepted, version: 2),
        ];

        foreach ($refusals as $refusal => $data) {
            $this->assertThrows(
                fn () => $this->dispatch(new AnswerQuestionCommand($question->id, $data)),
                fn (QuestionRefused $refused) => $refused->refusal === $refusal,
            );
        }

        $denial = AnswerQuestionData::new('Too dark.', QuestionVerdict::Denied, 1);

        $this->dispatch(new AnswerQuestionCommand($question->id, $denial));

        $denied = Question::query()->findOrFail($question->id);

        $this->assertSame(QuestionVerdict::Denied, $denied->verdict->get());
        $this->assertSame('Too dark.', $denied->reason->get());
        $this->assertSame('Denied version 1: Too dark.', $denied->answer->get());
    }

    public function test_what_is_shown_is_accepted_without_a_word(): void
    {
        $question = $this->shownQuestion($this->picture());
        $data = AnswerQuestionData::new(verdict: QuestionVerdict::Accepted, version: 1);

        $this->dispatch(new AnswerQuestionCommand($question->id, $data));

        $this->assertSame('Accepted version 1', Question::query()->findOrFail($question->id)->answer->get());
    }

    public function test_what_is_shown_without_choices_is_accepted_by_a_user_only(): void
    {
        $question = $this->shownQuestion($this->picture());
        $accept = new AnswerQuestionCommand(
            $question->id,
            AnswerQuestionData::new(verdict: QuestionVerdict::Accepted, version: 1),
        );

        $this->asActor($this->agentActor(), fn () => $this->assertThrows(
            fn () => $this->dispatch($accept),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.user_only',
        ));
    }

    private function answer(QuestionResource $question, string $text): AnswerQuestionCommand
    {
        return new AnswerQuestionCommand($question->id, AnswerQuestionData::new($text));
    }
}
