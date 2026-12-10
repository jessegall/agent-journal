<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;

#[Tests(CreateQuestionTool::class)]
final class CreateQuestionToolTest extends EngineTestCase
{
    public function test_a_question_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateQuestionTool::class, ['title' => 'Which database?', 'context' => 'Postgres or SQLite.'])->assertHasNoErrors();

        $this->assertDatabaseHas('questions', ['title' => 'Which database?']);
    }
}
