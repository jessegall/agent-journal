<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Domains\Exceptions\ShippedRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\BringBackSkill\BringBackSkillCommand;
use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\ShipsSkills;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BringBackSkillCommand::class)]
final class BringBackSkillTest extends EngineTestCase
{
    use SeedsAccounts;
    use ShipsSkills;

    public function test_a_deleted_shipped_skill_stays_away_until_it_is_brought_back(): void
    {
        $this->actingOwner();

        $skill = $this->ship('First.');

        $this->dispatch(new DeleteSkillCommand($skill->id));
        $this->ship('Second.');

        $this->assertSame(0, Skill::query()->count());

        $this->dispatch(new BringBackSkillCommand($skill->id));

        $this->assertSame('Second.', Skill::query()->sole()->body);
    }

    public function test_a_skill_agents_have_to_read_is_not_deleted(): void
    {
        $this->actingOwner();

        $skill = $this->ship('First.', isRequired: true);

        $this->assertThrows(fn () => $this->dispatch(new DeleteSkillCommand($skill->id)), ShippedRefused::class);
    }

    public function test_an_agent_does_not_delete_a_shipped_skill(): void
    {
        $this->actingOwner();

        $skill = $this->ship('First.');
        $delete = new DeleteSkillCommand($skill->id);

        $this->assertThrows(
            fn () => $this->asActor($this->agentActor(), fn () => $this->dispatch($delete)),
            ShippedRefused::class,
        );
    }
}
