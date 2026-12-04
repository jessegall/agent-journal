<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveScriptEditorChat;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Bus\Command;
use App\Profiles\Data\ProfileKey;
use App\Profiles\Policies\ProfileAdministrationPolicy;

/**
 * @extends Command<null>
 */
#[RetainedActorRequestKey]
#[Authorize(ProfileAdministrationPolicy::class, AccessType::Edit)]
final readonly class RemoveScriptEditorChatCommand extends Command
{
    public function __construct(public ProfileKey $profile, public string $placement) {}
}
