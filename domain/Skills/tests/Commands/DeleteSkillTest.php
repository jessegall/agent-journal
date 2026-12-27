<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use Domain\Skills\Commands\DeleteSkill\DeleteSkillCommand;
use Domain\Skills\Events\SkillDeleted;
use Domain\Skills\Tests\Support\SeedsOwnSkills;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteSkillCommand::class)]
final class DeleteSkillTest extends EngineTestCase
{
    use SeedsOwnSkills;

    public function test_the_skill_goes(): void
    {
        $skill = $this->skill();

        $this->recordEvents();

        $this->dispatch(new DeleteSkillCommand($skill->id));

        $this->assertDatabaseCount('skills', 0);
        $this->assertRaised(SkillDeleted::class);
    }
}
