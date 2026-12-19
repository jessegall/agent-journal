<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Mcp\Tools\AnswerQuestionTool;
use Domain\Questions\Resources\QuestionResource;

#[ToolTest(AnswerQuestionTool::class)]
final class AnswerQuestionToolTest extends EngineTestCase
{
    public function test_the_question_gets_its_answer(): void
    {
        $question = $this->question();

        JournalServer::tool(AnswerQuestionTool::class, [
            'question' => $question->id,
            'answer' => 'Postgres.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('questions', [
            'id' => $question->id,
            'answer' => 'Postgres.',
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
