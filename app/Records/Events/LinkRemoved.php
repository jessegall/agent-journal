<?php

declare(strict_types=1);

namespace App\Records\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A link between two records was removed.
 */
final readonly class LinkRemoved implements LinkEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $linkId,
    ) {}
}
