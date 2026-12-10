<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveProfileSettingsDraft;

use App\Bus\Attributes\Atomic;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Profiles\Commands\OpenProfileDrafts\OpenProfileDraftsCommand;
use Domain\Profiles\Commands\Support\ProfileCommandHandler;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\ProfileDraftResolver;
use Domain\Profiles\Resolvers\ProfileResolver;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftScope;
use Domain\Profiles\Resolvers\Scopes\ProfileScope;
use Domain\Profiles\Support\ProfileSettingsService;
use Generator;

#[Atomic]

final readonly class SaveProfileSettingsDraftHandler extends ProfileCommandHandler
{
    /**
     * @param  ProfileResolver<Profile>  $profile
     * @param  ProfileDraftResolver<ProfileDraft>  $draft
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock, Scoped(new ProfileScope())]
        private ProfileResolver $profile,

        #[Lock, Scoped(new ProfileDraftScope())]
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

        $draft = $this->draft->resolve();
        $profile = $this->profile->resolve();

        $activeRevision = $command->activeRevision;
        $settings = $command->settings;

        $profile->assertSettingsCurrent($activeRevision, $settings);

        $active = $profile->activeSnapshot();

        $this->settings->assertOffered($settings, $active);

        return $draft->stageSettings($settings, $command->settingsVersion, $activeRevision);
    }
}
