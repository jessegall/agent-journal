<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\PartRunEvent;
use App\Processes\Enums\CaptureStatus;

/**
 * A part of a run's capture took the state given.
 */
final readonly class PartRunCaptureMarked implements PartRunEvent, ProcessEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $partId,
        public CaptureStatus $status,
    ) {}
}
