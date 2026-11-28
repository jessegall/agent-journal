<?php

declare(strict_types=1);

namespace App\Problems\Values;

use App\Problems\Enums\ProblemRepairTrigger;

/**
 * A repair waiting to be claimed: the key it was asked under, the fingerprint it was confirmed on and who asked.
 */
final readonly class ProblemRepairIntent
{
    public function __construct(
        public string $key,
        public string $fingerprint,
        public ProblemRepairTrigger $trigger,
    ) {}
}
