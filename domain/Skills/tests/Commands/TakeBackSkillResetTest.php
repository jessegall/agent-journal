<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Skills\Commands\ResetSkill\ResetSkillCommand;
use Domain\Skills\Commands\TakeBackSkillReset\TakeBackSkillResetCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\ShipsSkills;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(TakeBackSkillResetCommand::class)]
final class TakeBackSkillResetTest extends EngineTestCase
{
    use ShipsSkills;

    public function test_the_text_a_reset_replaced_comes_back(): void
    {
        $this->actingOwner();

        $skill = $this->journalSkill();

        $this->rewrite($skill, 'Mine.');
        $this->dispatch(new ResetSkillCommand($skill->id, ShippedPartsData::new([Skill::TEXT_PART])));
        $this->dispatch(new TakeBackSkillResetCommand($skill->id));

        $taken = Skill::query()->findOrFail($skill->id);

        $this->assertSame('Mine.', $taken->body);
        $this->assertSame([Skill::TEXT_PART], $taken->changedParts());
    }
}
