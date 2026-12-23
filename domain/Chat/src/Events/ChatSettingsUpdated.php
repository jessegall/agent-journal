<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * The settings of a chat changed.
 */
final readonly class ChatSettingsUpdated implements ChatSettingsEvent
{
    public function __construct(public string $inboxId) {}
}
