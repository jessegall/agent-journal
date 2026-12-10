<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Events;

use App\Deprecated\Shell\Contracts\EvidencePermitEvent;
use App\Deprecated\Shell\Events\ShellEvent;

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
