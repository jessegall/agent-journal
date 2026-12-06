<?php

declare(strict_types=1);

namespace Tests\Commands\Profiles;

use App\Profiles\Commands\RevokeProfiles\RevokeProfilesCommand;
use App\Profiles\Models\ProfileRevisionRetirement;
use App\Profiles\ProfileKey;
use App\Resolvers\Profiles\ProfileRevisionResolver;
use App\Resolvers\Profiles\ProfileRevisionRetirementResolver;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

/**
 * The owner revokes a profile: it is retired and its current revision is retired exactly, once, so a revision before
 * it is not; revoking it again retires nothing more.
 */
#[TestsCommand(RevokeProfilesCommand::class)]
final class RevokeProfilesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_the_current_revision_is_retired_exactly(): void
    {
        $key = ProfileKey::fromString('agent');
        $this->journal->owner()->installProfiles();
        $current = ProfileRevisionResolver::currentFor($this->journal->profileCalled($key))->one()->resolve()->revision;

        $this->journal->asOwner(new RevokeProfilesCommand([$key]));

        $this->assertTrue($this->journal->profileCalled($key)->isRetired());
        $this->assertSame(
            [true, false],
            [
                ProfileRevisionRetirementResolver::isRetired(ProfileKey::fromString('agent'), $current)->resolve(),
                ProfileRevisionRetirementResolver::isRetired(ProfileKey::fromString('agent'), $current - 1)->resolve(),
            ],
        );
    }

    public function test_revoking_again_retires_nothing_more(): void
    {
        $key = ProfileKey::fromString('agent');
        $this->journal->owner()->installProfiles();
        $this->journal->asOwner(new RevokeProfilesCommand([$key]));

        $this->assertSame(1, $this->journal->asOwner(new RevokeProfilesCommand([$key]))->get());
        $this->assertSame(1, ProfileRevisionRetirement::query()->count());
    }
}
