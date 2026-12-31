<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

/**
 * A turn of an agent in an inbox that stands in line until a worker takes it.
 */
interface InboxTurn
{
    public string $actorId { get; }

    public string $inboxId { get; }
}
