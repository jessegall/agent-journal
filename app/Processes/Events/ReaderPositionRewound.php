<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Processes\Contracts\ReaderPositionEvent;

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
