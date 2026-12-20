<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Mcp\Tools\DeleteQuestionTool;
use Domain\Questions\Resources\QuestionResource;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(DeleteQuestionTool::class)]
final class DeleteQuestionToolTest extends EngineTestCase
{
    public function test_the_question_goes(): void
    {
        $question = $this->question();

        JournalServer::tool(DeleteQuestionTool::class, ['question' => $question->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('questions', ['id' => $question->id]);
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
