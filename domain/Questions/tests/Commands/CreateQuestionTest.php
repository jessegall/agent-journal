<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Events\QuestionCreated;
use Domain\Questions\Exceptions\QuestionRefused;

#[Tests(CreateQuestionCommand::class)]
final class CreateQuestionTest extends EngineTestCase
{
    private const string SAMPLE_WHICH_DATABASE = 'Which database?';

    public function test_a_question_gets_the_next_number(): void
    {
        $this->recordEvents();
        $authenticatedActorId = $this->actor()->getKey();

        $first = $this->dispatch(new CreateQuestionCommand($authenticatedActorId, CreateQuestionData::from([
            'title' => self::SAMPLE_WHICH_DATABASE,
            'context' => 'Postgres or SQLite.',
        ])));

        $second = $this->dispatch(new CreateQuestionCommand($authenticatedActorId, CreateQuestionData::from([
            'title' => self::SAMPLE_WHICH_DATABASE,
            'context' => 'Postgres or SQLite.',
        ])));

        $this->assertSame(self::SAMPLE_WHICH_DATABASE, $first->title);
        $this->assertSame($first->number + 1, $second->number);
        $this->assertRaised(QuestionCreated::class, fn (QuestionCreated $event) => $event->number === $second->number);
    }

    public function test_a_blank_title_is_refused(): void
    {
        $command = new CreateQuestionCommand($this->actor()->getKey(), CreateQuestionData::from([
            'title' => '  ',
            'context' => 'Postgres or SQLite.',
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), QuestionRefused::class);
        $this->assertDatabaseCount('questions', 0);
    }
}
