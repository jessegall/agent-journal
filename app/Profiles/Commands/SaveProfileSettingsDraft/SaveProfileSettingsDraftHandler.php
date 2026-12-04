<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileSettingsDraft;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\Profile;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\ProfileSettingsService;

final readonly class SaveProfileSettingsDraftHandler implements CommandHandler
{
    public function __construct(private ProfileSettingsService $settings) {}

    public function handle(SaveProfileSettingsDraftCommand $command): int
    {
        $draft = ProfileDraft::findLockedForProfile($command->profile);
        $profile = Profile::findLockedByKey($command->profile);
        $this->settings->assertCanSave($profile, $command->activeRevision, $command->settings);

        return $draft->stageSettings($command->settings, $command->settingsVersion, $command->activeRevision);
    }
}
