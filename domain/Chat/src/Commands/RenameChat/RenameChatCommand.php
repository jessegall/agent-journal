<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RenameChat;

use Domain\Chat\ChatCommand;

/**
 * Renames a chat the caller is in.
 *
 * @extends ChatCommand<null>
 *
 * @deprecated
 */
final readonly class RenameChatCommand extends ChatCommand
{
    public function __construct(public string $inboxId, public string $name) {}
}
