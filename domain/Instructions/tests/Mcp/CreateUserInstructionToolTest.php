<?php

declare(strict_types=1);

namespace Domain\Instructions\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Instructions\Mcp\Tools\CreateUserInstructionTool;
use Domain\Instructions\Tests\Support\SeedsInstructions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateUserInstructionTool::class)]
final class CreateUserInstructionToolTest extends EngineTestCase
{
    use SeedsInstructions;

    public function test_the_tool_runs_its_command(): void
    {
        $this->actor();

        JournalServer::tool(CreateUserInstructionTool::class, [
            'name' => 'Tone',
            'body' => 'Answer in short sentences.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('user_instructions', ['name' => 'Tone']);
    }
}
