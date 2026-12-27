<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Instructions\Mcp\Tools\UpdateUserInstructionTool;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateUserInstructionTool::class)]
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
