<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\EditScriptDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Dtos\DraftReplacement;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<ProfileDraftData>
 */
#[HandledBy(EditScriptDraftHandler::class)]
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::Edit)]
final readonly class EditScriptDraftCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public DraftReplacement $change) {}
}
