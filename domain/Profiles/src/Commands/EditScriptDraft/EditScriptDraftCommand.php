<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\EditScriptDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Profiles\Data\ProfileDraftData;
use Domain\Profiles\Dtos\DraftReplacement;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;
use App\Profiles\ProfileKey;

/**
 * @extends ProfileCommand<ProfileDraftData>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::Edit)]
final readonly class EditScriptDraftCommand extends ProfileCommand
{
    public function __construct(public ProfileKey $profile, public DraftReplacement $change) {}
}
