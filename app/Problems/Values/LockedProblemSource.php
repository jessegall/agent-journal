<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Models\Hosts\HostInstruction;

/**
 * A subject locked for the command transaction: what its check found, and the host's awaited upgrade instruction,
 * locked after the host, when one is out.
 */
final readonly class LockedProblemSource
{
    public function __construct(
        public ProblemCheck $check,
        public HostInstruction|null $instruction,
    ) {}
}
