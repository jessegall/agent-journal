<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Bus\Enums\CommandEntry;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\InstallBuiltInProfiles\InstallBuiltInProfilesCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\InUseProfileResolver;
use Domain\Profiles\Tests\TestCase;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;

/**
 * The journal installs its built-in profiles, the main agent's among them, which may delegate to each subagent
 * profile; installing again adds no profile.
 */
#[TestsCommand(InstallBuiltInProfilesCommand::class)]
final class InstallBuiltInProfilesTest extends TestCase
{
    use RefreshHookDatabase;

    private const string TRUSTED_ENTRY = 'built-in profiles';

    public function test_the_built_in_profiles_are_installed_once(): void
    {
        $this->journal->owner();
        Profile::query()->delete();

        $this->journal->runAtTrustedEntry(
            CommandEntry::HostControl,
            self::TRUSTED_ENTRY,
            new InstallBuiltInProfilesCommand(),
        );
        $installed = Profile::query()->count();
        $this->journal->runAtTrustedEntry(
            CommandEntry::HostControl,
            self::TRUSTED_ENTRY,
            new InstallBuiltInProfilesCommand(),
        );

        $this->assertTrue(Profile::query()->where('key', 'agent')->exists());
        $this->assertTrue(InUseProfileResolver::withKey(StartProfileKey::fromString('read-only-subagent'))->resolve());
        $this->assertTrue(InUseProfileResolver::withKey(StartProfileKey::fromString('writing-subagent'))->resolve());
        $this->assertSame($installed, Profile::query()->count());
    }
}
