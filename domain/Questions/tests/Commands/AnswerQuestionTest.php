<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Bus\EventSourceRegistry;
use Domain\Automation\Tests\Support\AutomatesChats;
use Domain\Core\Agents\Tests\Support\RecordsNativeChildren;
use Domain\Core\Inboxes\Tests\Support\SeedsInbox;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(AnswerQuestionCommand::class)]
final class AnswerQuestionTest extends EngineTestCase
{
    use AutomatesChats;
    use RecordsNativeChildren;
    use SeedsInbox;

    public function test_the_answer_ends_the_question(): void
    {
        $question = $this->question();

        $this->recordEvents();

        $answered = $this->dispatch($this->answer($question, ' Postgres. '));

        $this->assertSame([QuestionStatus::Answered, 'Postgres.'], [$answered->status, $answered->answer->get()]);
        $this->assertRaised(QuestionAnswered::class);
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

    public function test_an_answer_from_the_old_outbox_has_no_routing_facts(): void
    {
        $type = QuestionAnswered::class;

        $old = serialize((object) [
            'questionId' => 'old',
            'number' => 1,
            'answer' => 'Earlier answer',
        ]);

        $prefix = sprintf('O:%d:"%s":', strlen($type), $type);
        $event = unserialize(str_replace('O:8:"stdClass":', $prefix, $old));
        $sources = $this->app->make(EventSourceRegistry::class);

        $this->assertInstanceOf(QuestionAnswered::class, $event);
        $this->assertFalse(property_exists($event, 'answer'));
        $this->assertSame([], $sources->routesOf($event));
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

    private function question(): QuestionResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateQuestionCommand(
                CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.'),
            ),
        );
    }
}
