<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveProfileSettingsDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Data\ProfileSettingsData;
use App\Profiles\Policies\ProfileAdministrationPolicy;

/**
 * @extends Command<int>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfileAdministrationPolicy::class, AccessType::Edit)]
final readonly class SaveProfileSettingsDraftCommand extends Command
{
    public function __construct(
        public ProfileKey $profile,
        public int $settingsVersion,
        public int $activeRevision,
        public ProfileSettingsData $settings,
    ) {}
}
