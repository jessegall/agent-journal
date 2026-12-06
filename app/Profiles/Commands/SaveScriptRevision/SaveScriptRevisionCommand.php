<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveScriptRevision;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileCommand;
use App\Profiles\ProfileKey;

/**
 * @extends ProfileCommand<int>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::Create)]
final readonly class SaveScriptRevisionCommand extends ProfileCommand
{
    public function __construct(public ProfileKey $profile, public int $workingVersion, public int $savedRevision) {}
}
