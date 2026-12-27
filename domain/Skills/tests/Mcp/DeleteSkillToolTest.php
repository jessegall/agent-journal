<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Skills\Mcp\Tools\DeleteSkillTool;
use Domain\Skills\Tests\Support\SeedsOwnSkills;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteSkillTool::class)]
final class DeleteSkillToolTest extends EngineTestCase
{
    use SeedsOwnSkills;

    public function test_the_skill_goes(): void
    {
        $skill = $this->skill();

        JournalServer::tool(DeleteSkillTool::class, ['skill' => $skill->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('skills', ['id' => $skill->id]);
    }
}
