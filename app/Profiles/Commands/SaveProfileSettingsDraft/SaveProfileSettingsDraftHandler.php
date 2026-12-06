<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileSettingsDraft;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\ProfileSettingsService;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Support\Resolver\Attributes\Resolver;

final readonly class SaveProfileSettingsDraftHandler implements CommandHandler
{
    public function __construct(
        private ProfileSettingsService $settings,
        #[Resolver]
        private ProfileResolver $profileResolver,
        #[Resolver]
        private ProfileDraftResolver $profileDraftResolver,
    ) {}

    public function handle(SaveProfileSettingsDraftCommand $command): int
    {
        ProfileDraft::createMissing([$command->profile->key]);
        $draft = $this->profileDraftResolver->lockedFor($command->profile)->resolve();
        $profile = $this->profileResolver->withScope(new ProfileKeyScope($command->profile))->locked()->one()->resolve();
        $this->settings->assertCanSave($profile, $command->activeRevision, $command->settings);

        return $draft->stageSettings($command->settings, $command->settingsVersion, $command->activeRevision);
    }
}
