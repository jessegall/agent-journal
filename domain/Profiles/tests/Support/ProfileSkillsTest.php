<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Support\ProfileSkills;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Publishing\PinnedSkillReader;
use Domain\Skills\SkillsDomain;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(SkillsDomain::class)]
#[TestSubject(ProfileSkills::class)]
final class ProfileSkillsTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_only_an_agent_on_a_profile_with_the_skill_has_to_read_it(): void
    {
        $this->actor();
        $skill = $this->dispatch(new CreateSkillCommand(
            CreateSkillData::new('Releases', 'Before a release.', 'Do it.'),
        ));

        $with = $this->newActor()->actorId();
        $without = $this->newActor()->actorId();

        $this->dispatch(new AddProfileAgentCommand($this->profile(['skillIds' => [$skill->id]])->id, $with));
        $this->dispatch(new AddProfileAgentCommand($this->profile([])->id, $without));

        $reader = $this->app->make(PinnedSkillReader::class);

        $this->assertContains($skill->id, $reader->requiredSkillIdsOf($with));
        $this->assertNotContains($skill->id, $reader->requiredSkillIdsOf($without));
    }
}
