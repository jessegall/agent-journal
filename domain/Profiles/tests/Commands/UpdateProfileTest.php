<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\ProfilesStore;
use Domain\Profiles\Resources\ProfileResource;

#[Tests(UpdateProfileCommand::class)]
final class UpdateProfileTest extends EngineTestCase
{
    public function test_the_segments_given_change(): void
    {
        $profile = $this->profile();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateProfileCommand($profile->id, UpdateProfileData::from(['model' => 'opus'])));

        $this->assertSame('opus', $updated->model);
        $this->assertRaised(ProfileUpdated::class);
    }

    private function profile(): ProfileResource
    {
        $this->actor();

        return $this->domain(ProfilesStore::class)->create(CreateProfileData::from([
            'name' => 'Worker',
            'program' => 'claude',
            'model' => 'sonnet',
            'brief' => 'Write the code the task asks for.',
        ]));
    }
}
