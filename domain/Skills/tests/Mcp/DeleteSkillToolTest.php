<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Mcp\Tools\DeleteSkillTool;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsApi;

#[ToolTest(DeleteSkillTool::class)]
final class DeleteSkillToolTest extends EngineTestCase
{
    public function test_the_skill_goes(): void
    {
        $skill = $this->skill();

        JournalServer::tool(DeleteSkillTool::class, ['skill' => $skill->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);
    }

    private function skill(): SkillResource
    {
        $this->actor();

        return $this->domain(SkillsApi::class)->create(CreateSkillData::from([
            'name' => 'Messages',
            'description' => 'Read before answering messages.',
            'body' => '# Messages',
        ]));
    }
}
