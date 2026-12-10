<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Mcp\Tools\UpdateSkillTool;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsDomain;

#[Tests(UpdateSkillTool::class)]
final class UpdateSkillToolTest extends EngineTestCase
{
    public function test_the_skill_changes(): void
    {
        $skill = $this->skill();

        JournalServer::tool(UpdateSkillTool::class, ['skill' => $skill->id, 'body' => '# Messages, revised'])->assertHasNoErrors();

        $this->assertDatabaseHas('skills', ['id' => $skill->id, 'body' => '# Messages, revised']);
    }

    private function skill(): SkillResource
    {
        return $this->domain(SkillsDomain::class)->create($this->actor(), new CreateSkillData('Messages', 'Read before answering messages.', '# Messages'));
    }
}
