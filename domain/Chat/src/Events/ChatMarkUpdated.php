<?php

declare(strict_types=1);

namespace Domain\Chat\Events;

/**
 * A chat mark learned a detail after it was drawn.
 */
final readonly class ChatMarkUpdated implements ChatEvent
{
    public function __construct(public string $inboxId, public string $markId) {}
}
