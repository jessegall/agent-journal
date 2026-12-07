<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ApplyProfileSettings;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;
use App\Profiles\ProfileKey;

/**
 * @extends ProfileCommand<int>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class ApplyProfileSettingsCommand extends ProfileCommand
{
    public function __construct(public ProfileKey $profile, public int $settingsVersion, public int $activeRevision) {}
}
