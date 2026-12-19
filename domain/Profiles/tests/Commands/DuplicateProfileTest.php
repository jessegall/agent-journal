<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Domain\Profiles\Commands\DuplicateProfile\DuplicateProfileCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Events\ProfileCreated;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Tests\Support\SeedsProfiles;

#[CommandTest(DuplicateProfileCommand::class)]
final class DuplicateProfileTest extends EngineTestCase
{
    use SeedsProfiles;

    public function test_the_copy_has_the_values_of_the_profile_and_the_sequence_number_but_not_its_agents(): void
    {
        $this->actor();

        $profiles = $this->domain(ProfilesApi::class);

        $profile = $this->profile(['access' => [
            'tools' => ['read'],
            'folders' => ['docs'],
        ]]);

        $data = UpdateProfileData::from(['excludedInstructions' => ['shell']]);

        $this->dispatch(new UpdateProfileCommand($profile->id, $data));

        $profiles->addAgent($profile->id, $this->agentActor()->getKey());

        $this->recordEvents();

        $copy = $this->dispatch(new DuplicateProfileCommand($profile->id));
        $copied = $profiles->find($copy->id)->get();

        $this->assertSame(__('profiles.duplicate.name', ['name' => 'Worker']), $copied->name);
        $this->assertSame($profile->number + 1, $copied->number);
        $this->assertSame($profile->brief, $copied->brief);
        $this->assertSame($profile->model, $copied->model);
        $this->assertSame($profile->access->toArray(), $copied->access->toArray());
        $this->assertSame(['shell'], $copied->excludedInstructions);
        $this->assertSame([], $this->domain(ProfilesApi::class)->agentActorIdsOf($copied->id));
        $this->assertRaised(ProfileCreated::class, fn (ProfileCreated $event): bool => $event->profileId === $copy->id);
    }

    public function test_a_hidden_profile_is_not_duplicated(): void
    {
        $this->actor();

        $data = CreateProfileData::from([
            'name' => 'Checker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Check the work.',
        ]);

        $hidden = $this->dispatch(new CreateHiddenProfileCommand('checker', $data));

        $this->expectExceptionObject(ProfileRefused::hidden());

        $this->dispatch(new DuplicateProfileCommand($hidden->id));
    }
}
