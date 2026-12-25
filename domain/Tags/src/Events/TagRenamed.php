<?php

declare(strict_types=1);

namespace Domain\Tags\Events;

/**
 * A tag got another name.
 */
final readonly class TagRenamed implements TagEvent
{
    public function __construct(public string $tagId) {}
}
