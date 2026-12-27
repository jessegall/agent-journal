<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\RemoveShippedSkill\RemoveShippedSkillCommand;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Models\Skill;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveShippedSkillCommand::class)]
final class RemoveShippedSkillTest extends EngineTestCase
{
    public function test_a_shipped_skill_goes(): void
    {
        $this->actor();

        $skill = CreateSkillData::new(name: 'Trial', description: 'Read first.', body: 'Read the map first.');

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new('trial', $skill)));

        $skillId = Skill::query()->shippedAs('trial')->sole()->id;

        $this->recordEvents();

        $this->dispatch(new RemoveShippedSkillCommand($skillId));

        $this->assertDatabaseMissing('skills', ['id' => $skillId]);
        $this->assertRaised(SkillDeleted::class);
    }

    public function test_a_skill_somebody_wrote_is_not_found(): void
    {
        $this->actor();

        $skill = CreateSkillData::new(name: 'Trial', description: 'Read first.', body: 'Read the map first.');
        $skillId = $this->dispatch(new CreateSkillCommand($skill))->id;

        $this->assertThrows(
            fn () => $this->dispatch(new RemoveShippedSkillCommand($skillId)),
            ModelNotFoundException::class,
        );

        $this->assertDatabaseHas('skills', ['id' => $skillId]);
    }
}
