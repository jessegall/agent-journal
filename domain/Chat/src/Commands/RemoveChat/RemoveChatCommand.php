<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveChat;

use Domain\Chat\ChatCommand;

/**
 * Removes a group chat the caller is in, with the agents that live only in it.
 *
 * @extends ChatCommand<null>
 *
 * @deprecated
 */
final readonly class RemoveChatCommand extends ChatCommand
{
    public function __construct(public string $inboxId) {}
}
