<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\QuestionsStore;
use Domain\Questions\Resources\QuestionResource;

#[Tests(DeleteQuestionCommand::class)]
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

        return $this->domain(QuestionsStore::class)->create(CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'Postgres or SQLite.',
        ]));
    }
}
