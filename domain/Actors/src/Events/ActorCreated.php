<?php

declare(strict_types=1);

namespace Domain\Actors\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An actor was made.
 */
final readonly class ActorCreated implements BusMessage
{
    public function __construct(public string $actorKey) {}
}
