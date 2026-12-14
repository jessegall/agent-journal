<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Events;

/**
 * A new version of the files an agent gets was made.
 */
final readonly class PublicationVersionCreated implements PublicationEvent
{
    public function __construct(public string $actorId, public int $number) {}
}
