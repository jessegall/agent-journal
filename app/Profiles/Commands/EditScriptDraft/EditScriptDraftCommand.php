<?php

declare(strict_types=1);

namespace App\Profiles\Commands\EditScriptDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Dtos\DraftReplacement;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileCommand;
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
