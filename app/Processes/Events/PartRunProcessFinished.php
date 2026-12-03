<?php

declare(strict_types=1);

namespace App\Processes\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Processes\Contracts\PartRunEvent;

/**
 * A part of a run's process ended.
 */
final readonly class PartRunProcessFinished implements PartRunEvent, ProcessEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $partId,
    ) {}
}
