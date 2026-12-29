<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Skills\Commands\KeepSkillText\KeepSkillTextCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\ShipsSkills;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(KeepSkillTextCommand::class)]
final class KeepSkillTextTest extends EngineTestCase
{
    use ShipsSkills;

    public function test_a_new_version_leaves_the_users_text_and_is_answered_once(): void
    {
        $this->actingOwner();

        $skill = $this->ship('First.');

        $this->rewrite($skill, 'Mine.');
        $this->ship('Second.');

        $this->assertSame([Skill::TEXT_PART], Skill::query()->findOrFail($skill->id)->partsWithNewVersion());

        $this->dispatch(new KeepSkillTextCommand($skill->id, ShippedPartsData::new([Skill::TEXT_PART])));

        $kept = $this->ship('Second.');

        $this->assertSame('Mine.', $kept->body);
        $this->assertSame([], $kept->partsWithNewVersion());
    }
}
