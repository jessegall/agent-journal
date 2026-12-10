<?php

declare(strict_types=1);

namespace App\Shell\Events;

use App\Shell\Contracts\EvidencePermitEvent;

/**
 * An evidence permit expired unused.
 *
 * @deprecated
 */
final readonly class EvidencePermitExpired implements EvidencePermitEvent, ShellEvent
{
    public function __construct(
        public string $permitId,
    ) {}
}
