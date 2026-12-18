<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\ProfileRequirementData;
use Domain\Profiles\Http\Controllers\UpdateProfileController;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Tests\Support\SeedsProfiles;

#[Tests(UpdateProfileController::class)]
final class UpdateProfileControllerTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_filled_form_changes_the_profile_and_what_it_allows(): void
    {
        $this->actor();

        $profile = $this->profile();

        $form = [
            ...$this->form(),
            'tools' => [
                'read',
                'write',
            ],
            'journalTools' => [
                'messages_create',
            ],
            'folders' => "docs/\n\n.github",
            'canDispatchSubagents' => '1',
            'canDispatchNativeSubagents' => '1',
        ];

        $this->from(route('profiles.show', $profile->id))
            ->post(route('profiles.update', $profile->id), $form)
            ->assertRedirect(route('profiles.show', $profile->id));

        $changed = $this->domain(ProfilesApi::class)->findOrFail($profile->id);

        $this->assertSame('Reviewer', $changed->name);

        $expected = ProfileAccessData::from([
            'tools' => [
                'read',
                'write',
            ],
            'journalTools' => [
                'messages_create',
            ],
            'folders' => [
                'docs',
                '.github',
            ],
            'canDispatchSubagents' => true,
            'canDispatchNativeSubagents' => true,
        ]);

        $this->assertEquals($expected, $changed->access);
    }

    public function test_native_subagents_without_journal_subagents_come_back_as_an_error_of_their_switch(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $profile = $this->profile();

        $form = [
            ...$this->form(),
            'canDispatchNativeSubagents' => '1',
        ];

        $this->from(route('profiles.show', $profile->id))
            ->post(route('profiles.update', $profile->id), $form)
            ->assertSessionHasErrors('canDispatchNativeSubagents');

        $this->assertFalse(
            $this->domain(ProfilesApi::class)->findOrFail($profile->id)->access->canDispatchNativeSubagents,
        );
    }

    public function test_an_unknown_tool_and_a_folder_outside_the_project_come_back_as_errors(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $profile = $this->profile();
        $address = route('profiles.update', $profile->id);

        $this->post($address, [
            ...$this->form(),
            'journalTools' => [
                'nothing_here',
            ],
        ])->assertSessionHasErrors('journalTools.0');

        $this->post($address, [...$this->form(), 'folders' => '../other'])->assertSessionHasErrors('access.folders');

        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'name' => 'Worker']);
    }

    public function test_the_requirements_are_saved_and_a_chain_of_commands_comes_back_as_an_error(): void
    {
        $this->actor();

        $this->withExceptionHandling();

        $profile = $this->profile();
        $address = route('profiles.update', $profile->id);

        $tests = [
            'name' => 'Tests',
            'command' => 'composer test:affected',
        ];

        $this->post($address, [...$this->form(), 'requirements' => [$tests]])->assertSessionHasNoErrors();

        $this->post($address, [
            ...$this->form(),
            'requirements' => [
                [
                    'name' => 'Both',
                    'command' => 'a && b',
                ],
            ],
        ])->assertSessionHasErrors('requirements.0.command');

        $requirements = $this->domain(ProfilesApi::class)->findOrFail($profile->id)->requirements;

        $saved = array_map(
            static fn (ProfileRequirementData $requirement): array => $requirement->toArray(),
            $requirements,
        );

        $this->assertSame([$tests], $saved);
    }

    /**
     * @return array<string, string>
     */
    private function form(): array
    {
        return [
            'name' => 'Reviewer',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Review the change.',
            'canDispatchSubagents' => '0',
            'canDispatchNativeSubagents' => '0',
        ];
    }
}
