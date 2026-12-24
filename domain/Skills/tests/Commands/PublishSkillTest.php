<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use App\Engine\Domains\Exceptions\WrittenTextRefused;
use Domain\Skills\Commands\DraftSkill\DraftSkillCommand;
use Domain\Skills\Commands\PublishSkill\PublishSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Events\SkillPublished;
use Domain\Skills\Exceptions\SkillRefused;
use Domain\Skills\Models\Skill;
use Domain\Skills\Tests\Support\SeedsSkills;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(PublishSkillCommand::class)]
final class PublishSkillTest extends EngineTestCase
{
    use SeedsSkills;

    public function test_everybody_finds_it_and_agents_get_it_once_it_says_when_to_read_it(): void
    {
        $this->actor();

        $draft = $this->dispatch(new DraftSkillCommand());

        $this->dispatch(
            new UpdateSkillCommand($draft->id, UpdateSkillData::new(name: 'Deploy', body: self::FIRST_BODY)),
        );

        $this->recordEvents();

        $published = $this->dispatch(new PublishSkillCommand($draft->id));

        $this->assertSame('deploy', $published->folderName);
        $this->assertRaised(SkillPublished::class);
        $this->assertCount(1, Skill::offeredQuery()->get());
        $this->assertCount(0, Skill::offeredQuery()->readable()->get());

        $this->dispatch(new UpdateSkillCommand($draft->id, UpdateSkillData::new(description: 'Before a release.')));
        $this->assertCount(1, Skill::offeredQuery()->readable()->get());
    }

    public function test_a_draft_without_a_name_or_with_a_taken_one_stays_a_draft(): void
    {
        $this->actor();

        $this->skill('Deploy');

        $draft = $this->dispatch(new DraftSkillCommand());

        $this->assertThrows(fn () => $this->dispatch(new PublishSkillCommand($draft->id)), WrittenTextRefused::class);
        $this->dispatch(new UpdateSkillCommand($draft->id, UpdateSkillData::new(name: 'Deploy')));

        $this->assertThrows(fn () => $this->dispatch(new PublishSkillCommand($draft->id)), SkillRefused::class);
        $this->assertCount(1, Skill::offeredQuery()->get());
    }
}
