<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Instructions\Mcp\Tools\DeleteUserInstructionTool;
use Domain\Instructions\Tests\Support\SeedsInstructions;

#[ToolTest(DeleteUserInstructionTool::class)]
final class DeleteUserInstructionToolTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_the_tool_runs_its_command(): void
    {
        $instruction = $this->instruction();

        JournalServer::tool(DeleteUserInstructionTool::class, ['instruction' => $instruction->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('user_instructions', ['id' => $instruction->id]);
    }
}
