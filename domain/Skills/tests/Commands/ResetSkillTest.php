<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use App\Engine\Domains\Exceptions\ShippedRefused;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Skills\Commands\ResetSkill\ResetSkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\ShipsSkills;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ResetSkillCommand::class)]
final class ResetSkillTest extends EngineTestCase
{
    use SeedsAccounts;
    use ShipsSkills;

    public function test_a_changed_skill_gets_the_shipped_text_again(): void
    {
        $this->actingOwner();

        $skill = $this->journalSkill();
        $body = $skill->body;

        $this->rewrite($skill, 'Mine.');

        $this->assertSame([Skill::TEXT_PART], Skill::query()->findOrFail($skill->id)->changedParts());

        $this->dispatch(new ResetSkillCommand($skill->id, ShippedPartsData::new([Skill::TEXT_PART])));

        $reset = Skill::query()->findOrFail($skill->id);

        $this->assertSame($body, $reset->body);
        $this->assertSame([], $reset->changedParts());
        $this->assertSame([Skill::TEXT_PART], $reset->replacedParts());
    }

    public function test_an_agent_neither_changes_nor_resets_a_shipped_skill(): void
    {
        $this->actingOwner();

        $skill = $this->journalSkill();
        $agent = $this->agentActor();
        $reset = new ResetSkillCommand($skill->id, ShippedPartsData::new([Skill::TEXT_PART]));

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->rewrite($skill, 'Mine.')),
            ShippedRefused::class,
        );
        $this->assertThrows(fn () => $this->asActor($agent, fn () => $this->dispatch($reset)), ShippedRefused::class);
    }
}
