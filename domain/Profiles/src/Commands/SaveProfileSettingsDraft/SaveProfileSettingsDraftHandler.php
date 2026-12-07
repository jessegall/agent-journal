<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveProfileSettingsDraft;

use App\Bus\Contracts\CommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Support\ProfileSettingsService;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Domain\Profiles\Resolvers\Scopes\ProfileScope;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;

// ----------[ Scopes ]----------

#[Scoped(Profile::class, new ProfileScope())]

#[Scoped(ProfileDraft::class, new ProfileDraftScope())]

final readonly class SaveProfileSettingsDraftHandler implements CommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProfileResolver $profile,

        #[Lock]
        private ProfileDraftResolver $draft,

        // ----------[ Dependencies ]----------

        private ProfileSettingsService $settings,

    ) {}

    public function handle(SaveProfileSettingsDraftCommand $command): int
    {
        ProfileDraft::createForKeys([$command->profile->key]);

        $draft = $this->draft->resolve();
        $profile = $this->profile->resolve();

        $activeRevision = $command->activeRevision;
        $settings = $command->settings;

        $this->settings->assertCanSave($profile, $activeRevision, $settings);

        return $draft->stageSettings($settings, $command->settingsVersion, $activeRevision);
    }
}
