<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileSettingsDraft;

use App\Bus\Contracts\CommandHandler;
use App\Profiles\Models\ProfileDraft;
use App\Profiles\ProfileSettingsService;
use App\Resolvers\Profiles\ProfileDraftResolver;
use App\Resolvers\Profiles\ProfileResolver;
use App\Resolvers\Profiles\Scopes\ProfileDraftScope;
use App\Resolvers\Profiles\Scopes\ProfileKeyScope;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Resolver\Attributes\Scoped;

// ----------[ Resolver Scopes ]----------

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

final readonly class SaveProfileSettingsDraftHandler implements CommandHandler
{
    /**
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProfileResolver $profile,

        #[Lock, Load('currentRevision')]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ProfileSettingsService $settings,

    ) {}

    public function handle(SaveProfileSettingsDraftCommand $command): int
    {
        ProfileDraft::createForKeys([$command->profile->key]);
        $draft = $this->draft->resolve();
        $profile = $this->profile->withScope(new ProfileKeyScope($command->profile))->locked()->one()->resolve();
        $this->settings->assertCanSave($profile, $command->activeRevision, $command->settings);

        return $draft->stageSettings($command->settings, $command->settingsVersion, $command->activeRevision);
    }
}
