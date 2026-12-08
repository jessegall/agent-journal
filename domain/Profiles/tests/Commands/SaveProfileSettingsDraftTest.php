<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Sessions\Data\ProfileDriverDefaultSet;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\SaveProfileSettingsDraft\SaveProfileSettingsDraftCommand;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Exceptions\ProfileDraftRefused;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(SaveProfileSettingsDraftCommand::class)]
final class SaveProfileSettingsDraftTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_settings_draft_advances_its_version_and_refuses_a_stale_write(): void
    {
        $this->journal->owner()->installProfiles();
        $key = StartProfileKey::fromString('agent');
        $active = KeyedProfileResolver::withKey($key)->resolve()->currentRevision->revision;
        $settings = new ProfileSettingsData('Writer', '', new ProfileDriverDefaultSet(), [], []);

        $command = new SaveProfileSettingsDraftCommand(
            $key,
            settingsVersion: 0,
            activeRevision: $active,
            settings: $settings,
        );

        $this->assertSame(1, $this->journal->asOwner($command)->get());
        $this->assertSame(0, ProfileDraftResolver::forProfileOrNew($key)->resolve()->working_version);
        $stale = new SaveProfileSettingsDraftCommand(
            $key,
            settingsVersion: 0,
            activeRevision: $active,
            settings: new ProfileSettingsData('Editor', '', new ProfileDriverDefaultSet(), [], []),
        );
        $this->assertThrows(fn () => $this->journal->asOwner($stale), ProfileDraftRefused::class);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
