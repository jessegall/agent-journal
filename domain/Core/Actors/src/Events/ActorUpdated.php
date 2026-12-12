<?php

declare(strict_types=1);

namespace Domain\Core\Actors\Events;

/**
 * An actor's name changed.
 */
final readonly class ActorUpdated implements ActorEvent
{
    public function __construct(public string $actorId) {}
}
