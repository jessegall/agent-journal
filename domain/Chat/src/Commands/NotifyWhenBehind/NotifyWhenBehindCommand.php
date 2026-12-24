<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\NotifyWhenBehind;

use Domain\Chat\Commands\ChatCommand;

/**
 * Turns the notices that the copy of the chat's agent is behind on or off.
 *
 * @extends ChatCommand<null>
 */
final readonly class NotifyWhenBehindCommand extends ChatCommand
{
    public function __construct(public string $chatId, public bool $isNotified) {}
}
