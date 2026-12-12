<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Data\ProfileAccessData;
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
            'journalTools' => ['messages_create'],
            'folders' => "docs/\n\n.github",
        ];

        $this->from(route('profiles.show', $profile->id))->post(route('profiles.update', $profile->id), $form)->assertRedirect(route('profiles.show', $profile->id));

        $changed = $this->domain(ProfilesApi::class)->findOrFail($profile->id);
        $this->assertSame('Reviewer', $changed->name);

        $expected = ProfileAccessData::from([
            'tools' => [
                'read',
                'write',
            ],
            'journalTools' => ['messages_create'],
            'folders' => [
                'docs',
                '.github',
            ],
        ]);

        $this->assertEquals($expected, $changed->access);
    }

    public function test_an_unknown_tool_and_a_folder_outside_the_project_come_back_as_errors(): void
    {
        $this->actor();
        $this->withExceptionHandling();
        $profile = $this->profile();
        $address = route('profiles.update', $profile->id);

        $this->post($address, [
            ...$this->form(),
            'journalTools' => ['nothing_here'],
        ])->assertSessionHasErrors('journalTools.0');

        $this->post($address, [...$this->form(), 'folders' => '../other'])->assertSessionHasErrors('folders');
        $this->assertDatabaseHas('profiles', ['id' => $profile->id, 'name' => 'Worker']);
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
        ];
    }
}
