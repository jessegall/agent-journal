<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A chat mark was drawn.
 */
final readonly class ChatMarkCreated implements ChatEvent
{
    public function __construct(public string $inboxId, public string $markId) {}
}
