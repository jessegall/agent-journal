<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

/**
 * A tunnel was chosen or closed, was given a key, or is in another state.
 */
final readonly class JournalTunnelChanged implements JournalTunnelEvent
{
    public function __construct(public string $tunnelId) {}
}
