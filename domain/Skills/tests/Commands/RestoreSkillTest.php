<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use Domain\Skills\Commands\RestoreSkill\RestoreSkillCommand;
use Domain\Skills\Events\SkillRestored;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\SeedsSkills;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(RestoreSkillCommand::class)]
final class RestoreSkillTest extends EngineTestCase
{
    use SeedsSkills;

    public function test_the_earlier_text_comes_back_and_the_one_it_replaces_stays_in_the_history(): void
    {
        $this->actor();

        $skill = $this->skill();

        $this->writeLater($skill, 'Second text.');

        $this->recordEvents();

        $first = Skill::query()->findOrFail($skill->id)->findRevision(1)->get();
        $restored = $this->dispatch(new RestoreSkillCommand($skill->id, $first->id));

        $this->assertSame(self::FIRST_BODY, $restored->body);
        $this->assertRaised(SkillRestored::class);

        $this->assertDatabaseHas('skill_revisions', [
            'number' => 2,
            'body' => 'Second text.',
        ]);

        $this->assertDatabaseHas('skill_revisions', [
            'number' => 3,
            'body' => self::FIRST_BODY,
        ]);
    }
}
