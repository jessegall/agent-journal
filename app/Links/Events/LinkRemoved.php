<?php

declare(strict_types=1);

namespace App\Links\Events;

/**
 * A link between two records was removed.
 */
final readonly class LinkRemoved implements LinkEvent
{
    public function __construct(
        public string $linkId,
    ) {}
}
