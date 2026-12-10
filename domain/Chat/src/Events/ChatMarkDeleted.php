<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A chat mark was taken away.
 */
final readonly class ChatMarkDeleted implements ChatEvent
{
    public function __construct(public string $inboxId, public string $markId) {}
}
