<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileSettingsDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileCommand;
use App\Profiles\ProfileKey;

/**
 * @extends ProfileCommand<int>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class SaveProfileSettingsDraftCommand extends ProfileCommand
{
    public function __construct(
        public ProfileKey $profile,
        public int $settingsVersion,
        public int $activeRevision,
        public ProfileSettingsData $settings,
    ) {}
}
