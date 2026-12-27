<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Mcp\Tools\UpdateSkillTool;
use Domain\Skills\Resources\SkillResource;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateSkillTool::class)]
final class UpdateSkillToolTest extends EngineTestCase
{
    use SeedsAccounts;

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

    #[TestWith([true])]
    #[TestWith([false])]
    public function test_a_new_text_leaves_as_it_is_whether_every_agent_must_read_the_skill(bool $isRequired): void
    {
        $skill = $this->skill($isRequired);
        $agent = $this->agentActor();

        $use = fn (array $changes) => $this->asActor($agent, static fn () => JournalServer::tool(
            UpdateSkillTool::class,
            ['skill' => $skill->id, ...$changes],
        ));

        $use(['required' => ! $isRequired])->assertHasErrors();
        $use(['body' => self::REVISED_BODY])->assertHasNoErrors();

        $this->assertDatabaseHas('skills', [
            'id' => $skill->id,
            'body' => self::REVISED_BODY,
            'is_required' => $isRequired,
        ]);
    }

    private function skill(bool $isRequired = false): SkillResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateSkillCommand(
                CreateSkillData::new(
                    name: 'Messages',
                    description: 'Read before answering messages.',
                    body: self::BODY,
                    isRequired: $isRequired,
                ),
            ),
        );
    }
}
