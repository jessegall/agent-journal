<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ValidateScriptDraft;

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
#[HandledBy(ValidateScriptDraftHandler::class)]
#[Authorize(ProfilePolicy::class, AccessType::Execute)]
final readonly class ValidateScriptDraftCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public int $workingVersion) {}
}
