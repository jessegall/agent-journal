<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\ReaderPositionEvent;

/**
 * A reader failed on a run's output, so its interpretation stops there.
 */
final readonly class ReaderPositionFailed implements ProcessEvent, ReaderPositionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $positionId,
    ) {}
}
