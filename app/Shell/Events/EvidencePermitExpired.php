<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Processes\Events\ProcessEvent;
use App\Shell\Contracts\EvidencePermitEvent;

/**
 * An evidence permit expired unused.
 */
final readonly class EvidencePermitExpired implements EvidencePermitEvent, ProcessEvent
{
    public function __construct(
        public string $permitId,
    ) {}
}
