<?php

declare(strict_types=1);

namespace Domain\Profiles\Commands\RemoveScriptEditorChat;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use Domain\Profiles\Policies\ProfilePolicy;
use App\Profiles\ProfileKey;
use Domain\Profiles\ProfileCommand;

/**
 * @extends ProfileCommand<null>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfilePolicy::class, AccessType::AdministerProfiles)]
final readonly class RemoveScriptEditorChatCommand extends ProfileCommand
{
    public function __construct(public ProfileKey $profile, public string $position) {}
}
