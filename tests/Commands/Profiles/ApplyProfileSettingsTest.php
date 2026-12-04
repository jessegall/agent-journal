<?php

declare(strict_types=1);

namespace Tests\Commands\Profiles;

use App\Profiles\Commands\ApplyProfileSettings\ApplyProfileSettingsCommand;
use App\Profiles\Commands\EditScriptDraft\EditScriptDraftCommand;
use App\Profiles\Commands\SaveProfileSettingsDraft\SaveProfileSettingsDraftCommand;
use App\Profiles\Data\ProfileDriverDefaults;
use App\Profiles\Data\ProfileDriverPreference;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Dtos\DraftReplacement;
use App\Profiles\Enums\ModelTier;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\Models\ProfileRevision;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(ApplyProfileSettingsCommand::class)]
final class ApplyProfileSettingsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_settings_publish_without_changing_the_active_or_working_script(): void
    {
        $this->journal->owner()->installProfiles();
        $key = ProfileKey::fromString('agent');
        $current = ProfileRevision::findCurrentOf(Profile::findByKey($key));
        $working = 'CHECK-NOT-A-VALID-SCRIPT';
        $this->journal->asOwner(new EditScriptDraftCommand($key, new DraftReplacement(0, 0, '', $working)));
        $settings = ProfileSettingsData::from([
            'label' => 'Writer',
            'description' => '',
            'defaults' => new ProfileDriverDefaults(),
            'grants' => $current->authorization->grants,
            'skills' => [],
            'preferredTier' => ModelTier::Exceptional,
            'preferredDriver' => ProfileDriverPreference::from(['driver' => null]),
        ]);
        $version = $this->journal->asOwner(new SaveProfileSettingsDraftCommand($key, 0, $current->revision, $settings));

        $this->journal->asOwner(new ApplyProfileSettingsCommand($key, $version, $current->revision));

        $profile = Profile::findByKey($key);
        $this->assertSame('Writer', $profile->label);
        $active = ProfileRevision::findCurrentOf($profile);
        $this->assertEquals($current->script_source, $active->script_source);
        $snapshot = $active->snapshot($key);
        $this->assertSame(ModelTier::Exceptional, $snapshot->preferredTier);
        $this->assertNull($snapshot->start->preferredDriver);
        $this->assertSame($working, ProfileDraft::createForProfile($key)->workingSource()->text);
    }
}
