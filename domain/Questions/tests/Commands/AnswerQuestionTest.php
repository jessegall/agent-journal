<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Http\Actions\ReaderActionAddress;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Resources\QuestionResource;
use Domain\Questions\Tests\Support\QuestionAssertableJournal;
use Domain\Questions\Tests\Support\SeedsQuestions;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AnswerQuestionCommand::class)]
final class AnswerQuestionTest extends EngineTestCase
{
    use AutomatesChats;
    use RecordsNativeChildren;
    use SeedsInbox;
    use SeedsQuestions;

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

    private function answer(QuestionResource $question, string $text): AnswerQuestionCommand
    {
        return new AnswerQuestionCommand($question->id, AnswerQuestionData::new($text));
    }
}
