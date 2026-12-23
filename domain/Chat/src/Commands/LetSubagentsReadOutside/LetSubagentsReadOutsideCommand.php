<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\LetSubagentsReadOutside;

use Domain\Chat\Commands\ChatCommand;

/**
 * Lets the subagents of a chat read outside their folder, or keeps them in it.
 *
 * @extends ChatCommand<null>
 */
final readonly class LetSubagentsReadOutsideCommand extends ChatCommand
{
    public function __construct(public string $chatId, public bool $isAllowed) {}
}
