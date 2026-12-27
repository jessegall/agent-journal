<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

use Domain\Core\Agents\Contracts\OutsideReachEvent;

/**
 * The settings of a chat changed.
 */
final readonly class ChatSettingsUpdated implements ChatSettingsEvent, OutsideReachEvent
{
    public function __construct(public string $inboxId) {}
}
