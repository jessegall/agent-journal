<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Skills\Mcp\Tools\CreateSkillTool;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateSkillTool::class)]
final class CreateSkillToolTest extends EngineTestCase
{
    public function test_a_skill_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateSkillTool::class, [
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('skills', ['name' => 'Messages']);
    }
}
