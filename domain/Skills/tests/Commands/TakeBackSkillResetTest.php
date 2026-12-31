<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use App\Engine\Triggers\Data\MessageWordConditionData;
use Domain\Skills\Commands\ResetSkill\ResetSkillCommand;
use Domain\Skills\Commands\TakeBackSkillReset\TakeBackSkillResetCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Shipping\ShippedSkillWriter;
use Domain\Skills\Tests\Support\ShipsSkills;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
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

    #[WritesRecords('a user changes the conditions of a shipped skill, which no command does yet')]
    public function test_conditions_a_user_changed_are_restored_and_taken_back_on_their_own(): void
    {
        $this->actingOwner();

        $this->app->make(ShippedSkillWriter::class)->write();

        $skill = Skill::query()->shippedAs('transcripts')->sole();
        $shipped = $skill->triggers;

        $skill->rememberShipped();

        $skill->triggers = [];

        $skill->save();

        $this->assertSame([Skill::TRIGGERS_PART], Skill::query()->findOrFail($skill->id)->changedParts());

        $this->dispatch(new ResetSkillCommand($skill->id, ShippedPartsData::new([Skill::TRIGGERS_PART])));

        $reset = Skill::query()->findOrFail($skill->id);

        $this->assertEquals($shipped, $reset->triggers);
        $this->assertSame(2, $reset->trigger_version);
        $this->assertInstanceOf(MessageWordConditionData::class, $reset->savedTriggers()[0]->condition);

        $this->dispatch(new TakeBackSkillResetCommand($skill->id));

        $taken = Skill::query()->findOrFail($skill->id);

        $this->assertSame([], $taken->triggers);
        $this->assertSame(3, $taken->trigger_version);
    }
}
