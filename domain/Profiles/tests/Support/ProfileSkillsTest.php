<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use App\Engine\Options\Some;
use Domain\Profiles\Models\Profile;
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

    public function test_a_missing_skill_stays_in_the_selection_without_showing_its_id(): void
    {
        $this->actor();
        $profile = $this->profile(['skillIds' => ['missing']]);

        $skills = $this->app->make(ProfileSkills::class)->read($profile->id);

        $this->assertSame('missing', $skills->chosen[0]->value);
        $this->assertSame(__('core.app_context.shell_menu.unavailable'), $skills->chosen[0]->label);
    }

    public function test_one_skill_can_be_added_and_removed_without_losing_the_others(): void
    {
        $this->actor();
        $profile = $this->profile(['skillIds' => ['first']]);
        $this->dispatch(new UpdateProfileCommand($profile->id, UpdateProfileData::new(), addSkill: new Some('second')));
        $this->dispatch(new UpdateProfileCommand($profile->id, UpdateProfileData::new(), removeSkill: new Some('second')));

        $this->assertSame(['first'], Profile::query()->findOrFail($profile->id)->skill_ids);
    }

    public function test_a_selected_skill_beyond_the_suggestions_is_shown(): void
    {
        $this->actor();

        for ($number = 1; $number <= 201; $number++) {
            $skill = $this->dispatch(new CreateSkillCommand(
                CreateSkillData::new("Skill {$number}", 'A skill.', 'Read it.'),
            ));
        }

        $profile = $this->profile(['skillIds' => [$skill->id]]);
        $skills = $this->app->make(ProfileSkills::class)->read($profile->id);

        $this->assertContains($skill->id, array_column($skills->chosen, 'value'));

        $other = $this->profile();
        $withOriginal = $this->app->make(ProfileSkills::class)->read($other->id, [$skill->id]);
        $this->assertContains($skill->id, array_column($withOriginal->available, 'value'));
    }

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
