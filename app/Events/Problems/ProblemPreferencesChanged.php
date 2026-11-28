<?php

declare(strict_types=1);

namespace App\Events\Problems;

use App\Problems\Contracts\ProblemEvent;
use App\Support\ActorReference;

/**
 * An owner ignored a problem, showed one again, or wrote an auto-fix rule.
 */
final readonly class ProblemPreferencesChanged implements ProblemEvent
{
    public function __construct(
        public ActorReference $owner,
    ) {}
}
