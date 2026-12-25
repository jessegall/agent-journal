<?php

declare(strict_types=1);

namespace Domain\Tags\Events;

/**
 * A tag was put on records.
 */
final readonly class RecordsTagged implements TagEvent
{
    public function __construct(public string $tagId) {}
}
