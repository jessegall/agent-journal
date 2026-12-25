<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

/**
 * A repository came on the list of a chat, or was taken off it.
 */
final readonly class ChatRepositoryUpdated implements ChatRepositoryEvent
{
    public function __construct(public string $repositoryId, public string $inboxId) {}
}
