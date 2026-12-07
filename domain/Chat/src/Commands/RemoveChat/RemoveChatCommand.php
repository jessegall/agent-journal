<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveChat;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Inboxes\Policies\InboxPolicy;
use Domain\Chat\ChatCommand;

/**
 * Removes a group chat the caller is in, with the agents that live only in it.
 *
 * @extends ChatCommand<null>
 */
#[HandledBy(RemoveChatHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::Edit)]
final readonly class RemoveChatCommand extends ChatCommand
{
    public function __construct(public string $inboxId) {}
}
