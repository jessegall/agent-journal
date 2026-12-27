<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Questions\Mcp\Tools\UpdateQuestionTool;
use Domain\Questions\Tests\Support\SeedsQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateQuestionTool::class)]
final class UpdateQuestionToolTest extends EngineTestCase
{
    use SeedsQuestions;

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
}
