<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Processes\Events\ProcessEvent;
use App\Shell\Contracts\EvidencePermitEvent;

/**
 * An evidence permit was used by a run.
 */
final readonly class EvidencePermitConsumed implements EvidencePermitEvent, ProcessEvent
{
    public function __construct(
        public string $permitId,
        public string $runId,
    ) {}
}
