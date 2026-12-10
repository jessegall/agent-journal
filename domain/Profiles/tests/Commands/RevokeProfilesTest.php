<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\RevokeProfiles\RevokeProfilesCommand;
use Domain\Profiles\Models\ProfileRevisionRetirement;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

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
        $key = StartProfileKey::fromString('agent');
        $this->journal->owner()->installProfiles();
        $current = $this->journal->profileCalled($key)->currentRevision->revision;

        $this->journal->asOwner(new RevokeProfilesCommand([$key]));

        $this->assertTrue($this->journal->profileCalled($key)->isRetired());
        $this->assertSame(
            [true, false],
            [
                KeyedProfileResolver::withKey(StartProfileKey::fromString('agent'))->resolve()->isRevisionRetired($current),
                KeyedProfileResolver::withKey(StartProfileKey::fromString('agent'))->resolve()->isRevisionRetired($current - 1),
            ],
        );
    }

    public function test_revoking_again_retires_nothing_more(): void
    {
        $key = StartProfileKey::fromString('agent');
        $this->journal->owner()->installProfiles();
        $this->journal->asOwner(new RevokeProfilesCommand([$key]));

        $this->assertSame(1, $this->journal->asOwner(new RevokeProfilesCommand([$key]))->get());
        $this->assertSame(1, ProfileRevisionRetirement::query()->count());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
