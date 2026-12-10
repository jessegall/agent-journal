<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Events;

use App\Deprecated\Processes\Contracts\ReaderPositionEvent;
use App\Deprecated\Processes\Events\ProcessEvent;

/**
 * A reader's position moved on to a later checkpoint.
 *
 * @deprecated
 */
final readonly class ReaderPositionAdvanced implements ProcessEvent, ReaderPositionEvent
{
    public function __construct(
        public string $positionId,
    ) {}
}
