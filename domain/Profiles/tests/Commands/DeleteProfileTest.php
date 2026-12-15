<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Events\ProfileDeleted;
use Domain\Profiles\ProfilesApi;
use Domain\Profiles\Resources\ProfileResource;

#[CommandTest(DeleteProfileCommand::class)]
final class DeleteProfileTest extends EngineTestCase
{
    public function test_the_profile_goes(): void
    {
        $profile = $this->profile();

        $this->recordEvents();

        $this->dispatch(new DeleteProfileCommand($profile->id));

        $this->assertDatabaseCount('profiles', 0);
        $this->assertRaised(ProfileDeleted::class);
    }

    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->domain(ProfilesApi::class)->create(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));
    }
}
