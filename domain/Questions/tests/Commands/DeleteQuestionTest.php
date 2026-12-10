<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\QuestionsDomain;
use Domain\Questions\Resources\QuestionResource;

#[Tests(DeleteQuestionCommand::class)]
final class DeleteQuestionTest extends EngineTestCase
{
    public function test_the_question_goes(): void
    {
        $question = $this->question();
        $this->recordEvents();

        $this->dispatch(new DeleteQuestionCommand($this->actor()->getKey(), $question->id));

        $this->assertDatabaseCount('questions', 0);
        $this->assertRaised(QuestionDeleted::class);
    }

    private function question(): QuestionResource
    {
        return $this->domain(QuestionsDomain::class)->create($this->actor(), new CreateQuestionData('Which database?', 'Postgres or SQLite.'));
    }
}
