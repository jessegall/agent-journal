<?php

declare(strict_types=1);

namespace App\Profiles\Commands\CheckScriptDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Policies\ProfileCheckPolicy;

/**
 * @extends Command<ProfileDraftData>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfileCheckPolicy::class, AccessType::Execute)]
final readonly class CheckScriptDraftCommand extends Command
{
    public function __construct(public ProfileKey $profile, public int $workingVersion) {}
}
