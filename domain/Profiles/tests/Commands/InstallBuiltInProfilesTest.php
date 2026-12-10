<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\InstallBuiltInProfiles\InstallBuiltInProfilesCommand;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Resolvers\InUseProfileResolver;
use Domain\Profiles\Tests\TestCase;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The journal installs the profiles its configuration names, and none when it names none; installing again adds no
 * profile.
 */
#[TestsCommand(InstallBuiltInProfilesCommand::class)]
final class InstallBuiltInProfilesTest extends TestCase
{
    use RefreshHookDatabase;

    private const string TRUSTED_ENTRY = 'built-in profiles';

    public function test_the_configured_profiles_are_installed_once(): void
    {
        config(['journal.profiles' => ['revision' => 1, 'profiles' => ['scribe' => []]]]);
        $this->journal->owner();
        Profile::query()->delete();

        $this->journal->asSystem(new InstallBuiltInProfilesCommand(), self::TRUSTED_ENTRY);
        $installed = Profile::query()->count();
        $this->journal->asSystem(new InstallBuiltInProfilesCommand(), self::TRUSTED_ENTRY);

        $this->assertTrue(InUseProfileResolver::withKey(StartProfileKey::fromString('scribe'))->resolve());
        $this->assertSame($installed, Profile::query()->count());
    }

    public function test_no_profile_is_installed_when_the_configuration_names_none(): void
    {
        $this->journal->owner();
        Profile::query()->delete();

        $this->journal->asSystem(new InstallBuiltInProfilesCommand(), self::TRUSTED_ENTRY);

        $this->assertSame(0, Profile::query()->count());
    }
}
