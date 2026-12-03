<?php

declare(strict_types=1);

namespace App\Profiles\Commands\CheckScriptDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Bus\Contracts\RecordCommand;
use App\Profiles\Commands\Concerns\TargetsScriptProfile;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Policies\ProfileCheckPolicy;

/** @extends Command<ProfileDraftData> */
#[Authorize(ProfileCheckPolicy::class, AccessType::Execute)]
#[RetainedActorRequestKey]
final readonly class CheckScriptDraftCommand extends Command implements RecordCommand
{
    use TargetsScriptProfile;

    public function __construct(public ProfileKey $profile, public int $workingVersion) {}
}
