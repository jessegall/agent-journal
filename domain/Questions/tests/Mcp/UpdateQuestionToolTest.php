<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Mcp\Tools\UpdateQuestionTool;
use Domain\Questions\QuestionsStore;
use Domain\Questions\Resources\QuestionResource;

#[Tests(UpdateQuestionTool::class)]
final class UpdateQuestionToolTest extends EngineTestCase
{
    public function test_the_question_changes(): void
    {
        $question = $this->question();

        JournalServer::tool(UpdateQuestionTool::class, [
            'question' => $question->id,
            'answer' => 'Postgres.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('questions', ['id' => $question->id, 'answer' => 'Postgres.']);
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
