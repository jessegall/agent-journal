<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ReadScriptDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileCommand;
use App\Profiles\ProfileKey;

/**
 * @extends ProfileCommand<ProfileDraftData>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::Read)]
final readonly class ReadScriptDraftCommand extends ProfileCommand
{
    public function __construct(public ProfileKey $profile) {}
}
