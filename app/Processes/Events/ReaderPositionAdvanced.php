<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ReaderPositionEvent;

/**
 * A reader's position moved on to a later checkpoint.
 */
final readonly class ReaderPositionAdvanced implements ProcessEvent, ReaderPositionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $positionId,
    ) {}
}
