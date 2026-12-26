<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\LetAgentsReadOutside;

use Domain\Chat\Commands\ChatCommand;

/**
 * Lets the child agents of a chat read outside their folder, or keeps them in it.
 *
 * @extends ChatCommand<null>
 */
final readonly class LetAgentsReadOutsideCommand extends ChatCommand
{
    public function __construct(public string $chatId, public bool $isAllowed) {}
}
