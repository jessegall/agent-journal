<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\TellWhenBehind;

use Domain\Chat\Commands\ChatCommand;

/**
 * Has the agent of a chat told that its copy of the project is behind, or keeps that quiet.
 *
 * @extends ChatCommand<null>
 */
final readonly class TellWhenBehindCommand extends ChatCommand
{
    public function __construct(public string $chatId, public bool $isTold) {}
}
