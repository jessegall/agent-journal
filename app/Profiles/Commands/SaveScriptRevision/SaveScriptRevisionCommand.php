<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveScriptRevision;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Policies\ProfileDraftPolicy;

/**
 * @extends Command<int>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfileDraftPolicy::class, AccessType::Create)]
final readonly class SaveScriptRevisionCommand extends Command
{
    public function __construct(public ProfileKey $profile, public int $workingVersion, public int $savedRevision) {}
}
