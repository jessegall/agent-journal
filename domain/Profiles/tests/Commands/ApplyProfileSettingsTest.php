<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Agents\Enums\ModelTier;
use App\Deprecated\Sessions\Data\ProfileDriverDefaultSet;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\ApplyProfileSettings\ApplyProfileSettingsCommand;
use Domain\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use Domain\Profiles\Commands\SaveProfileSettingsDraft\SaveProfileSettingsDraftCommand;
use Domain\Profiles\Data\ProfileDriverPreference;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Dtos\DraftReplacement;
use Domain\Profiles\Resolvers\KeyedProfileResolver;
use Domain\Profiles\Resolvers\WorkingDraftResolver;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

#[TestsCommand(ApplyProfileSettingsCommand::class)]
final class ApplyProfileSettingsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_settings_publish_without_changing_the_active_or_working_script(): void
    {
        $this->journal->owner()->installProfiles();
        $key = StartProfileKey::fromString('agent');
        $current = KeyedProfileResolver::withKey($key)->resolve()->currentRevision;
        $working = 'CHECK-NOT-A-VALID-SCRIPT';
        $this->journal->asOwner(new EditScriptDraftCommand($key, new DraftReplacement(0, 0, '', $working)));
        $settings = ProfileSettingsData::from([
            'label' => 'Writer',
            'description' => '',
            'defaults' => new ProfileDriverDefaultSet(),
            'grants' => $current->authorization->grants,
            'skills' => [],
            'preferredTier' => ModelTier::Exceptional,
            'preferredDriver' => ProfileDriverPreference::from(['driver' => null]),
        ]);
        $version = $this->journal->asOwner(
            new SaveProfileSettingsDraftCommand($key, settingsVersion: 0, activeRevision: $current->revision, settings: $settings),
        )->get();

        $this->journal->asOwner(new ApplyProfileSettingsCommand($key, $version, $current->revision));

        $profile = KeyedProfileResolver::withKey($key)->resolve();
        $this->assertSame('Writer', $profile->label);
        $active = $profile->currentRevision;
        $this->assertEquals($current->script_source, $active->script_source);
        $snapshot = $active->snapshot($key);
        $this->assertSame(ModelTier::Exceptional, $snapshot->preferredTier);
        $this->assertNull($snapshot->start->preferredDriver);
        $this->assertSame($working, WorkingDraftResolver::of($key)->resolve()->workingSource()->text);
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
