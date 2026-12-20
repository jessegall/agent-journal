<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use Domain\Skills\Commands\DraftSkill\DraftSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Events\SkillDrafted;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\SeedsSkills;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DraftSkillCommand::class)]
final class DraftSkillTest extends EngineTestCase
{
    use SeedsSkills;

    public function test_an_empty_draft_is_given_again_and_a_written_one_stays(): void
    {
        $this->actor();

        $this->recordEvents();

        $first = $this->dispatch(new DraftSkillCommand());

        $this->assertSame($first->id, $this->dispatch(new DraftSkillCommand())->id);
        $this->assertRaised(SkillDrafted::class);

        $this->dispatch(new UpdateSkillCommand($first->id, UpdateSkillData::new(name: 'Deploy')));
        $this->assertNotSame($first->id, $this->dispatch(new DraftSkillCommand())->id);
    }

    public function test_two_users_never_share_a_draft_and_nobody_finds_it(): void
    {
        $this->actor();

        $first = $this->dispatch(new DraftSkillCommand());
        $other = $this->newActor();
        $second = $this->asActor($other, fn () => $this->dispatch(new DraftSkillCommand()));

        $this->assertNotSame($first->id, $second->id);
        $this->assertTrue(Skill::offeredQuery()->get()->isEmpty());
        $this->assertSame([$first->id], Skill::reachableQuery()->get()->modelKeys());
    }

    public function test_a_draft_may_have_the_name_of_another_skill_while_it_is_written(): void
    {
        $this->actor();

        $this->skill('Deploy');

        $draft = $this->dispatch(new DraftSkillCommand());
        $named = $this->dispatch(new UpdateSkillCommand($draft->id, UpdateSkillData::new(name: 'Deploy')));

        $this->assertSame('Deploy', $named->name);
    }
}
