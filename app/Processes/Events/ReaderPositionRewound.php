<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ReaderPositionEvent;

/**
 * A reader's position went back to a checkpoint it consumed, provisional again.
 */
final readonly class ReaderPositionRewound implements ProcessEvent, ReaderPositionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $positionId,
    ) {}
}
