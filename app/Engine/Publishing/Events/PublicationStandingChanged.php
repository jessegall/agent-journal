<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Events;

/**
 * An agent fell behind or caught up.
 */
final readonly class PublicationStandingChanged implements PublicationStandingEvent
{
    public function __construct(public string $actorId, public bool $isBehind) {}
}
