<?php

declare(strict_types=1);

namespace App\Profiles\Commands\ReadScriptDraft;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Profiles\Data\ProfileDraftData;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Policies\ProfileDraftPolicy;

/**
 * @extends Command<ProfileDraftData>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfileDraftPolicy::class, AccessType::Read)]
final readonly class ReadScriptDraftCommand extends Command
{
    public function __construct(public ProfileKey $profile) {}
}
