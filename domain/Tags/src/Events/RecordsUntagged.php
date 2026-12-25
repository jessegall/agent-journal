<?php

declare(strict_types=1);

namespace Domain\Tags\Events;

/**
 * A tag was taken off records.
 */
final readonly class RecordsUntagged implements TagEvent
{
    public function __construct(public string $tagId) {}
}
