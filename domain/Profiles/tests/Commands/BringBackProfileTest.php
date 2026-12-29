<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use Domain\Profiles\Commands\BringBackProfile\BringBackProfileCommand;
use Domain\Profiles\Commands\DeleteProfile\DeleteProfileCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\ShipsProfiles;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(BringBackProfileCommand::class)]
final class BringBackProfileTest extends EngineTestCase
{
    use ShipsProfiles;

    public function test_a_deleted_shipped_profile_stays_away_until_it_is_brought_back(): void
    {
        $this->actingOwner();

        $profile = $this->ship('First.');

        $this->dispatch(new DeleteProfileCommand($profile->id));
        $this->ship('Second.');

        $this->assertSame(0, Profile::query()->count());

        $this->dispatch(new BringBackProfileCommand($profile->id));

        $this->assertSame('Second.', Profile::query()->sole()->brief);
    }
}
