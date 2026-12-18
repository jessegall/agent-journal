<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Events\QuestionCreated;
use Illuminate\Validation\ValidationException;

#[CommandTest(CreateQuestionCommand::class)]
final class CreateQuestionTest extends EngineTestCase
{
    private const string SAMPLE_WHICH_DATABASE = 'Which database?';

    public function test_a_question_gets_the_sequence_number(): void
    {
        $this->recordEvents();

        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateQuestionCommand(CreateQuestionData::from([
            'title' => self::SAMPLE_WHICH_DATABASE,
            'context' => 'Postgres or SQLite.',
        ])));

        $second = $this->dispatch(new CreateQuestionCommand(CreateQuestionData::from([
            'title' => self::SAMPLE_WHICH_DATABASE,
            'context' => 'Postgres or SQLite.',
        ])));

        $this->assertSame(self::SAMPLE_WHICH_DATABASE, $first->title);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(QuestionCreated::class, fn (QuestionCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $this->actor();

        $command = new CreateQuestionCommand(CreateQuestionData::from([
            'title' => '  ',
            'context' => 'Postgres or SQLite.',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ValidationException::class);
        $this->assertDatabaseCount('questions', 0);
    }
}
