<?php

declare(strict_types=1);

namespace App\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An actor works no more, such as that of a deleted agent. It stays for the messages and runs that name it; what it
 * kept to work with goes.
 */
final readonly class ActorRetired implements BusMessage
{
    public function __construct(public string $actorId) {}
}
