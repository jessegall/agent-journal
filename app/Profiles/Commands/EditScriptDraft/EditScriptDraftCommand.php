<?php

declare(strict_types=1);

namespace App\Profiles\Commands\EditScriptDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Bus\Contracts\RecordCommand;
use App\Profiles\Commands\Concerns\TargetsScriptProfile;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Dtos\DraftReplacement;
use App\Profiles\Policies\ProfileDraftPolicy;

/** @extends Command<ProfileDraftData> */
#[Authorize(ProfileDraftPolicy::class, AccessType::Edit)]
#[RetainedActorRequestKey]
final readonly class EditScriptDraftCommand extends Command implements RecordCommand
{
    use TargetsScriptProfile;

    public function __construct(public ProfileKey $profile, public DraftReplacement $change) {}
}
