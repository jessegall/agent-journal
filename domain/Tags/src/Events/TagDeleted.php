<?php

declare(strict_types=1);

namespace Domain\Tags\Events;

/**
 * A tag was deleted, and its records stay.
 */
final readonly class TagDeleted implements TagEvent
{
    public function __construct(public string $tagId) {}
}
