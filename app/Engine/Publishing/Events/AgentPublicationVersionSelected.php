<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Events;

use App\Engine\States\Contracts\OneActorChange;

/**
 * An agent's next turn reads another version of its files.
 */
final readonly class AgentPublicationVersionSelected implements OneActorChange, PublicationEvent
{
    public function __construct(public string $actorId, public int $number) {}
}
