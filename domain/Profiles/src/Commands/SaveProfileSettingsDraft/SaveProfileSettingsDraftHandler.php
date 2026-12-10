<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveProfileSettingsDraft;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Support\ProfileSettingsService;
use Generator;

/**
 * @deprecated
 */
#[Atomic]

final readonly class SaveProfileSettingsDraftHandler extends ProfileCommandHandler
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

    /**
     * @return Generator<int, OpenProfileDraftsCommand, mixed, int>
     */
    public function handle(SaveProfileSettingsDraftCommand $command): Generator
    {
        yield new OpenProfileDraftsCommand([$command->profile->key]);

        $draft = $this->draft->ofProfile($command->profile)->resolve();
        $profile = $this->profile->withKey($command->profile)->resolve();

        $activeRevision = $command->activeRevision;
        $settings = $command->settings;

        $profile->assertSettingsCurrent($activeRevision, $settings);

        $active = $profile->activeSnapshot();

        $this->settings->assertOffered($settings, $active);

        return $draft->stageSettings($settings, $command->settingsVersion, $activeRevision);
    }
}
