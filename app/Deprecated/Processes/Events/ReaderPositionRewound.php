<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\ReaderPositionEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A reader's position went back to a checkpoint it consumed, provisional again.
 *
 * @deprecated
 */
final readonly class ReaderPositionRewound implements ProcessEvent, ReaderPositionEvent
{
    public function __construct(
        public string $positionId,
    ) {}
}
