<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Mcp\Tools\UpdateSkillTool;
use Domain\Skills\Resources\SkillResource;

#[ToolTest(UpdateSkillTool::class)]
final class UpdateSkillToolTest extends EngineTestCase
{
    private const string BODY = '# Messages';

    private const string REVISED_BODY = '# Messages, revised';

    public function test_the_skill_changes(): void
    {
        $skill = $this->skill();

        JournalServer::tool(UpdateSkillTool::class, [
            'skill' => $skill->id,
            'body' => self::REVISED_BODY,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'body' => self::REVISED_BODY,
        ]);
    }

    public function test_a_skill_becomes_required(): void
    {
        $skill = $this->skill();

        JournalServer::tool(UpdateSkillTool::class, [
            'skill' => $skill->id,
            'required' => true,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'is_required' => true,
        ]);
    }

    private function skill(): SkillResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: self::BODY,
                ),
            ),
        );
    }
}
