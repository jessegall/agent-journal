<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Shell\Contracts\EvidencePermitEvent;

/**
 * An evidence permit was used by a run.
 *
 * @deprecated
 */
final readonly class EvidencePermitConsumed implements EvidencePermitEvent, ShellEvent
{
    public function __construct(
        public string $permitId,
        public string $runId,
    ) {}
}
