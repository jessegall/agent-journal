<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartScriptEditorChat;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileKey;
use Domain\Chat\ChatCommand;

/**
 * @extends ChatCommand<string>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class StartScriptEditorChatCommand extends ChatCommand
{
    public function __construct(public ProfileKey $profile) {}
}
