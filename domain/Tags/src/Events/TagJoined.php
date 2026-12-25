<?php

declare(strict_types=1);

namespace Domain\Tags\Events;

/**
 * A tag got the records of another, which is gone.
 */
final readonly class TagJoined implements TagEvent
{
    public function __construct(public string $tagId) {}
}
