<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RenameChat;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\Policies\InboxPolicy;
use Domain\Chat\ChatCommand;

/**
 * Renames a chat the caller is in.
 *
 * @extends ChatCommand<null>
 */
#[HandledBy(RenameChatHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::Edit)]
final readonly class RenameChatCommand extends ChatCommand
{
    public function __construct(public string $inboxId, public string $name) {}
}
