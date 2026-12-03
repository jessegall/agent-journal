<?php

declare(strict_types=1);

namespace App\Profiles\Commands\SaveScriptRevision;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Bus\Contracts\RecordCommand;
use App\Profiles\Commands\Concerns\TargetsScriptProfile;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Policies\ProfileDraftPolicy;

/** @extends Command<int> */
#[Authorize(ProfileDraftPolicy::class, AccessType::Create)]
#[RetainedActorRequestKey]
final readonly class SaveScriptRevisionCommand extends Command implements RecordCommand
{
    use TargetsScriptProfile;

    public function __construct(public ProfileKey $profile, public int $workingVersion, public int $savedRevision) {}
}
