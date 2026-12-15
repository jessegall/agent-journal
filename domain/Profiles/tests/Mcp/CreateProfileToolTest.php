<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Profiles\Mcp\Tools\CreateProfileTool;

#[ToolTest(CreateProfileTool::class)]
final class CreateProfileToolTest extends EngineTestCase
{
    public function test_a_profile_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('profiles', ['name' => 'Worker']);
    }

    public function test_a_model_of_a_different_program_is_refused(): void
    {
        $this->actor();

        JournalServer::tool(CreateProfileTool::class, [
            'name' => 'Worker',
            'program' => 'codex',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ])->assertHasErrors();

        $this->assertDatabaseCount('profiles', 0);
    }
}
