<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\ReaderPositionEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A reader failed on a run's output, so its interpretation stops there.
 *
 * @deprecated
 */
final readonly class ReaderPositionFailed implements ProcessEvent, ReaderPositionEvent
{
    public function __construct(
        public string $positionId,
    ) {}
}
