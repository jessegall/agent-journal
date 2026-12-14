<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Events;

/**
 * What an agent would get from a publish changed, so it may be behind or up to date again.
 */
final readonly class PublicationCompared implements PublicationEvent
{
    public function __construct(public string $actorId, public bool $isBehind) {}
}
