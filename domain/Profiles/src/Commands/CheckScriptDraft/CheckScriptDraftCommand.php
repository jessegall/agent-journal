<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\CheckScriptDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<ProfileDraftData>
 */
#[RetainedActorRequestKey]
#[HandledBy(CheckScriptDraftHandler::class)]
#[Authorize(ProfilePolicy::class, AccessType::Execute)]
final readonly class CheckScriptDraftCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public int $workingVersion) {}
}
