<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Skills\Mcp\Tools\CreateSkillTool;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CreateSkillTool::class)]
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

    public function test_an_agent_makes_no_skill_every_agent_must_read(): void
    {
        $this->actor();

        JournalServer::tool(CreateSkillTool::class, [
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
            'required' => true,
        ])->assertHasErrors();

        $this->assertDatabaseCount('skills', 0);
    }
}
