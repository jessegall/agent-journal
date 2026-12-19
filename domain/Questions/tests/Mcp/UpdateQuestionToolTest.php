<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Mcp\Tools\UpdateQuestionTool;
use Domain\Questions\Resources\QuestionResource;

#[ToolTest(UpdateQuestionTool::class)]
final class UpdateQuestionToolTest extends EngineTestCase
{
    private const string CONTEXT = 'Postgres, SQLite or MySQL.';

    public function test_the_question_changes(): void
    {
        $question = $this->question();

        JournalServer::tool(UpdateQuestionTool::class, [
            'question' => $question->id,
            'context' => self::CONTEXT,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'context' => self::CONTEXT,
        ]);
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
