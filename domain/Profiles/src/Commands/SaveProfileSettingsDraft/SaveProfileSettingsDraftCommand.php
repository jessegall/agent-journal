<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\SaveProfileSettingsDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileSettingsData;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<int>
 */
#[RetainedActorRequestKey]
#[HandledBy(SaveProfileSettingsDraftHandler::class)]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class SaveProfileSettingsDraftCommand extends ProfileCommand
{
    public function __construct(
        public StartProfileKey $profile,
        public ProfileSettingsData $settings,
        public int $settingsVersion,
        public int $activeRevision,
    ) {}
}
