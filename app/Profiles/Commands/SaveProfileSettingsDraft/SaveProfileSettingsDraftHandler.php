<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileSettingsDraft;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\ProfileDraftService;
use App\Profiles\ProfileSettingsService;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SaveProfileSettingsDraftHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

        // ----------[ Dependencies ]----------

        private ProfileSettingsService $settings,
        private ProfileDraftService $profileDrafts,

    ) {}

    public function handle(SaveProfileSettingsDraftCommand $command): int
    {
        $draft = $this->profileDrafts->lockedDraftOf($command->profile);
        $profile = $this->profile->withScope(new ProfileKeyScope($command->profile))->locked()->one()->resolve();
        $this->settings->assertCanSave($profile, $command->activeRevision, $command->settings);

        return $draft->stageSettings($command->settings, $command->settingsVersion, $command->activeRevision);
    }
}
