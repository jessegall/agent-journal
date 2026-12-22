<?php

declare(strict_types=1);

namespace App\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An actor left the journal, and the heir takes over what it kept.
 */
final readonly class ActorLeft implements BusMessage
{
    public function __construct(public string $actorId, public string $heirId) {}
}
