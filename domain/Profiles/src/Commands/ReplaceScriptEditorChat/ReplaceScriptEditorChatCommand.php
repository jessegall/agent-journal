<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\ReplaceScriptEditorChat;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Sessions\Support\StartProfileKey;
use App\Support\Data\RecordIdentity;
use Domain\Profiles\Policies\ProfilePolicy;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<RecordIdentity>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(ReplaceScriptEditorChatHandler::class)]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class ReplaceScriptEditorChatCommand extends ProfileCommand
{
    public function __construct(public StartProfileKey $profile, public string $position) {}
}
