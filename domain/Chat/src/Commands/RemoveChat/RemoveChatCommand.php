<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveChat;

use Domain\Chat\ChatCommand;

/**
 * @extends ChatCommand<null>
 */
final readonly class RemoveChatCommand extends ChatCommand
{
    public function __construct(public string $inboxId) {}
}
