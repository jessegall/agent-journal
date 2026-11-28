<?php

declare(strict_types=1);

namespace App\Events\Problems;

use App\Problems\Contracts\ProblemEvent;

/**
 * An occurrence was opened, observed anew, repaired, closed or handed to an agent.
 */
final readonly class ProblemChanged implements ProblemEvent
{
    public function __construct(
        public string $problemId,
    ) {}
}
