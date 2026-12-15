<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Instructions\Mcp\Tools\UpdateUserInstructionTool;
use Domain\Instructions\Tests\Support\SeedsInstructions;

#[ToolTest(UpdateUserInstructionTool::class)]
final class UpdateUserInstructionToolTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_the_tool_runs_its_command(): void
    {
        $instruction = $this->instruction();

        JournalServer::tool(UpdateUserInstructionTool::class, [
            'instruction' => $instruction->id,
            'name' => 'Voice',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('user_instructions', ['name' => 'Voice']);
    }
}
