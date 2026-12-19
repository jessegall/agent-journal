<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Mcp\Tools\IndexSkillsTool;
use Domain\Skills\SkillsApi;

#[ToolTest(IndexSkillsTool::class)]
final class IndexSkillsToolTest extends EngineTestCase
{
    public function test_the_skills_come_a_page_at_a_time_and_the_required_filter_narrows_them(): void
    {
        $this->actor();

        $skills = $this->domain(SkillsApi::class);

        $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(name: 'Deploys', description: 'Read before a deploy.', body: 'Steps.'),
            ),
        );

        $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: 'Answer first.',
                    isRequired: true,
                ),
            ),
        );

        JournalServer::tool(IndexSkillsTool::class, ['page_size' => 1])
            ->assertSee(['"name":"Messages"', '"total":2'])
            ->assertDontSee('"name":"Deploys"');

        JournalServer::tool(IndexSkillsTool::class, ['filter' => 'required'])
            ->assertSee(['"name":"Messages"', '"total":1']);
    }
}
