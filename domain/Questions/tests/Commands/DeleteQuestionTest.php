<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\Resources\QuestionResource;

#[CommandTest(DeleteQuestionCommand::class)]
final class DeleteQuestionTest extends EngineTestCase
{
    public function test_the_question_goes(): void
    {
        $question = $this->question();

        $this->recordEvents();

        $this->dispatch(new DeleteQuestionCommand($question->id));

        $this->assertDatabaseCount('questions', 0);
        $this->assertRaised(QuestionDeleted::class);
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
