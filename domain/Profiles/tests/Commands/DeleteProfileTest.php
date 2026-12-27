<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Events\ProfileDeleted;
use Domain\Profiles\Tests\Support\SeedsOwnProfiles;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(DeleteProfileCommand::class)]
final class DeleteProfileTest extends EngineTestCase
{
    use SeedsOwnProfiles;

    public function test_the_profile_goes(): void
    {
        $profile = $this->profile();

        $this->recordEvents();

        $this->dispatch(new DeleteProfileCommand($profile->id));

        $this->assertDatabaseCount('profiles', 0);
        $this->assertRaised(ProfileDeleted::class);
    }
}
