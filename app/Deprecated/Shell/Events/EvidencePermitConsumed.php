<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Shell\Contracts\EvidencePermitEvent;
use App\Deprecated\Shell\Events\ShellEvent;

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
