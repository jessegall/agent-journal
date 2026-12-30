<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Drivers\Codex\CodexAccountProvider;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Http\Controllers\UpdateProfileController;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resources\ProfileResource;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateProfileController::class)]
final class UpdateProfileControllerTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_one_skill_change_keeps_the_other_choices(): void
    {
        $profile = $this->seeded();

        $this->change($profile, ['skillIds' => ['first']])->assertSessionHasNoErrors();
        $this->change($profile, ['addSkill' => 'second'])->assertSessionHasNoErrors();

        $this->assertSame(['first', 'second'], $this->reread($profile)->skill_ids);
        $this->change($profile, ['removeSkill' => 'second'])->assertSessionHasNoErrors();
        $this->assertSame(['first'], $this->reread($profile)->skill_ids);
    }

    public function test_a_new_name_alone_changes_only_the_name(): void
    {
        $profile = $this->seeded();

        $this->change($profile, ['name' => 'Reviewer'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profiles.show', $profile->id));

        $changed = $this->reread($profile);

        $this->assertSame('Reviewer', $changed->name);
        $this->assertSame('Write the code the task asks for.', $changed->brief);
        $this->assertSame('sonnet', $changed->model);
    }

    public function test_a_user_lets_the_agents_open_addresses(): void
    {
        $profile = $this->seeded();

        $this->assertFalse($this->reread($profile)->access->canOpenAddresses);

        $this->change($profile, ['access' => ['canOpenAddresses' => true]])->assertSessionHasNoErrors();

        $this->assertTrue($this->reread($profile)->access->canOpenAddresses);
    }

    public function test_a_save_keeps_the_shell_to_commits_and_the_tools_of_a_plugin(): void
    {
        $profile = $this->seeded();

        $access = [
            'journalTools' => ['words_next'],
            'onlyCommits' => true,
        ];

        $this->dispatch(new UpdateProfileCommand($profile->id, UpdateProfileData::new(access: ProfileAccessData::from($access))));

        $this->change($profile, ['access' => [
            ...$access,
            'folders' => ['app'],
        ]])->assertSessionHasNoErrors();

        $saved = $this->reread($profile)->access;

        $this->assertTrue($saved->onlyCommits);
        $this->assertSame(['words_next'], $saved->journalTools);
    }

    public function test_a_new_brief_is_saved_and_a_blank_one_is_refused(): void
    {
        $profile = $this->seeded();

        $this->change($profile, ['brief' => 'Review the change.'])->assertSessionHasNoErrors();
        $this->change($profile, ['brief' => ''])->assertSessionHasErrors('brief');
        $this->change($profile, ['name' => ''])->assertSessionHasErrors('name');

        $this->assertSame('Review the change.', $this->reread($profile)->brief);
    }

    public function test_a_new_driver_takes_the_choice_the_profile_has_for_it(): void
    {
        $profile = $this->seeded();
        $codex = new CodexAccountProvider();

        $this->change($profile, ['driver' => $codex->key()])->assertSessionHasNoErrors();

        $changed = $this->reread($profile);

        $this->assertSame($codex->key(), $changed->driver->key());
        $this->assertSame('gpt-6.1-terra', $changed->model);
        $this->assertSame($profile->choices[1]->effort, $changed->effort);
    }

    public function test_a_model_and_an_effort_change_one_at_a_time(): void
    {
        $profile = $this->seeded();

        $this->change($profile, ['model' => 'opus'])->assertSessionHasNoErrors();
        $this->change($profile, ['effort' => 'low'])->assertSessionHasNoErrors();
        $this->change($profile, ['driver' => 'nobody'])->assertSessionHasErrors('driver');

        $changed = $this->reread($profile);

        $this->assertSame('opus', $changed->model);
        $this->assertSame('low', $changed->effort);
    }

    public function test_what_the_profile_allows_is_saved_whole_and_an_empty_list_allows_everything(): void
    {
        $profile = $this->seeded();

        $this->change($profile, ['access' => [
            'tools' => ['read'],
            'journalTools' => ['messages_create'],
            'folders' => ['docs/'],
            'canStartAgents' => true,
            'canStartNativeAgents' => true,
        ]])->assertSessionHasNoErrors();

        $expected = ProfileAccessData::from([
            'tools' => ['read'],
            'journalTools' => ['messages_create'],
            'folders' => ['docs'],
            'canStartAgents' => true,
            'canStartNativeAgents' => true,
        ]);

        $this->assertEquals($expected, $this->reread($profile)->access);

        $this->change($profile, ['access' => ['journalTools' => []]])->assertSessionHasNoErrors();

        $this->assertEquals(ProfileAccessData::from(), $this->reread($profile)->access);
    }

    public function test_an_unknown_tool_a_folder_outside_and_native_agents_alone_are_refused(): void
    {
        $profile = $this->seeded();

        $this->change($profile, ['access' => ['journalTools' => ['nothing_here']]])
            ->assertSessionHasErrors('access.journalTools.0');

        $this->change($profile, ['access' => ['folders' => ['../other']]])
            ->assertSessionHasErrors('access.folders');

        $this->change($profile, ['access' => ['canStartNativeAgents' => true]])
            ->assertSessionHasErrors('access.canStartAgents');

        $this->assertEquals(ProfileAccessData::from(), $this->reread($profile)->access);
    }

    public function test_an_address_with_its_port_is_saved_and_a_private_one_is_refused(): void
    {
        $profile = $this->seeded();

        $server = [
            'address' => '203.0.113.7',
            'port' => 22,
        ];

        $private = [
            'address' => '10.43.0.10',
            'port' => 22,
        ];

        $this->change($profile, ['access' => ['addresses' => [$server]]])->assertSessionHasNoErrors();

        $this->change($profile, ['access' => ['addresses' => [$server, $private]]])
            ->assertSessionHasErrors('access.addresses.1.address');

        $this->change($profile, ['access' => ['addresses' => [[
            'address' => '203.0.113.7',
            'port' => 70000,
        ]]]])
            ->assertSessionHasErrors('access.addresses.0.port');

        $this->assertSame(['203.0.113.7:22'], $this->reread($profile)->access->addressLabels());
    }

    public function test_the_checks_are_saved_and_a_chain_of_commands_is_refused(): void
    {
        $profile = $this->seeded();

        $tests = [
            'name' => 'Tests',
            'command' => 'composer test:affected',
        ];

        $this->change($profile, ['requirements' => [$tests]])->assertSessionHasNoErrors();

        $this->change($profile, ['requirements' => [[
            'name' => 'Both',
            'command' => 'a && b',
        ]]])
            ->assertSessionHasErrors('requirements.0.command');

        $saved = array_map(
            static fn (ProfileRequirementData $requirement): array => $requirement->toArray(),
            $this->reread($profile)->requirements->all(),
        );

        $this->assertSame([$tests], $saved);

        $this->change($profile, ['requirements' => []])->assertSessionHasNoErrors();

        $this->assertSame([], $this->reread($profile)->requirements->all());
    }

    /**
     * A saved profile, made by a signed-in actor that keeps its errors.
     */
    private function seeded(): ProfileResource
    {
        $this->actor();

        $this->withExceptionHandling();

        return $this->profile();
    }

    /**
     * Sends one change from the profile's page.
     *
     * @param  ProfileResource  $profile
     * @param  array<string, mixed>  $change
     * @return TestResponse<Response>
     */
    private function change(ProfileResource $profile, array $change): TestResponse
    {
        return $this->from(route('profiles.show', $profile->id))->post(route('profiles.update', $profile->id), $change);
    }

    /**
     * The profile as it is stored now.
     */
    private function reread(ProfileResource $profile): Profile
    {
        return Profile::query()->findOrFail($profile->id);
    }
}
