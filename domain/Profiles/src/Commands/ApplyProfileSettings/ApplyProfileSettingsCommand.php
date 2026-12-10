<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ApplyProfileSettings;

use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<int>
 *
 * @deprecated
 */
#[RetainedActorRequestKey]
final readonly class ApplyProfileSettingsCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public int $settingsVersion, public int $activeRevision) {}
}
