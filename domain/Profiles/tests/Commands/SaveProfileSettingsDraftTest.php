<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use Domain\Profiles\Commands\SaveProfileSettingsDraft\SaveProfileSettingsDraftCommand;
use App\Profiles\Data\ProfileDriverDefaultSet;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Exceptions\ProfileDraftRefused;
use App\Profiles\ProfileKey;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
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
        $key = ProfileKey::fromString('agent');
        $active = ProfileResolver::byKey($key)->one()->resolve()->currentRevision->revision;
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
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
