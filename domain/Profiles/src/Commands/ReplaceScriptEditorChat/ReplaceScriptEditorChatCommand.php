<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ReplaceScriptEditorChat;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileKey;
use App\Support\Data\RecordIdentity;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<RecordIdentity>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class ReplaceScriptEditorChatCommand extends ProfileCommand
{
    public function __construct(public ProfileKey $profile, public string $position) {}
}
