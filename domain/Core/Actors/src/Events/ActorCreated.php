<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Events;

/**
 * An actor was made.
 */
final readonly class ActorCreated implements ActorEvent
{
    public function __construct(public string $actorId) {}
}
