<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RenameChat;

use Domain\Chat\ChatCommand;

/** @extends ChatCommand<null> */
final readonly class RenameChatCommand extends ChatCommand
{
    public function __construct(public string $inboxId, public string $name) {}
}
