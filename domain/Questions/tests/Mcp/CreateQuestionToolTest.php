<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateQuestionTool::class)]
final class CreateQuestionToolTest extends EngineTestCase
{
    private const string SAMPLE_WHICH_DATABASE = 'Which database?';

    public function test_a_question_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateQuestionTool::class, [
            'title' => self::SAMPLE_WHICH_DATABASE,
            'context' => 'Postgres or SQLite.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('questions', ['title' => self::SAMPLE_WHICH_DATABASE]);
    }
}
