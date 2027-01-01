<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\Some;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Support\ProfileSkills;
use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Publishing\PinnedSkillReader;
use Domain\Skills\Resources\SkillResource;
use Domain\Skills\SkillsDomain;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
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

        $this->addSkills(200);
        $skill = $this->skillNamed('Skill 201');

        $this->putLast($skill, 200_000);

        $profile = $this->profile(['skillIds' => [$skill->id]]);
        $skills = $this->app->make(ProfileSkills::class)->read($profile->id);

        $this->assertContains($skill->id, array_column($skills->chosen, 'value'));

        $other = $this->profile();
        $withOriginal = $this->app->make(ProfileSkills::class)->read($other->id, [$skill->id]);
        $this->assertContains($skill->id, array_column($withOriginal->available, 'value'));
    }

    public function test_a_skill_beyond_the_first_offered_is_found_and_a_late_required_one_is_counted(): void
    {
        $this->actor();

        $this->addSkills(200);

        $late = $this->skillNamed('Deploys');
        $required = $this->skillNamed('Releases', isRequired: true);

        $this->putLast($late, 200_000);
        $this->putLast($required, 200_001);
        $profile = $this->profile();
        $reader = $this->app->make(ProfileSkills::class);

        $first = $reader->read($profile->id);
        $found = $reader->read($profile->id, words: new Some('deplo'));
        $taken = $reader->read($profile->id, words: new Some('releas'));

        $this->assertNotContains($late->id, array_column($first->available, 'value'));
        $this->assertContains($required->id, array_column($first->everyAgent, 'value'));
        $this->assertSame([$late->id], array_column($found->available, 'value'));
        $this->assertSame([], $taken->available);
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

    /**
     * Makes one skill and writes the rest of them as copies of it.
     */
    #[WritesRecords('more skills than a test has time to make one by one')]
    private function addSkills(int $count): void
    {
        $first = (array) DB::table('skills')->where('id', $this->skillNamed('Skill 1')->id)->first();
        $copies = [];

        foreach (range(2, $count) as $number) {
            $copies[] = [
                ...$first,
                'id' => strtolower((string) Str::ulid()),
                'number' => 100_000 + $number,
                'name' => "Skill {$number}",
                'folder_name' => "skill-{$number}",
            ];
        }

        DB::table('skills')->insert($copies);
    }

    /**
     * Numbers the skill after the copies, as one made after them is.
     */
    #[WritesRecords('a skill made after copies that took no number from the counter')]
    private function putLast(SkillResource $skill, int $number): void
    {
        DB::table('skills')->where('id', $skill->id)->update(['number' => $number]);
    }

    private function skillNamed(string $name, bool $isRequired = false): SkillResource
    {
        $data = CreateSkillData::new($name, 'A skill.', 'Read it.', isRequired: $isRequired);

        return $this->dispatch(new CreateSkillCommand($data));
    }
}
