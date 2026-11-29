<?php

declare(strict_types=1);

namespace App\Problems;

use App\Models\Problems\Problem;
use App\Models\Projects\Host;
use App\Problems\Enums\ProblemType;
use App\Problems\Exceptions\ProblemRefused;

/**
 * Locks a repair's target in the one order every path keeps, host then problem: the problem's subject is read
 * first, without a lock, as it never changes.
 */
final readonly class LockedProblemTargets
{
    /**
     * @throws ProblemRefused
     */
    public function lockFor(string $problemId): LockedProblemTarget
    {
        $subject = Problem::query()->findOrFail($problemId)->observation->subject;

        if ($subject->type !== ProblemType::HostRelease) {
            throw ProblemRefused::unavailable();
        }

        $host = Host::query()->whereKey($subject->id)->lockForUpdate()->first() ?? throw ProblemRefused::unavailable();
        $problem = Problem::findLockedById($problemId);

        if ($problem->observation->subject->key() !== $subject->key()) {
            throw ProblemRefused::changed();
        }

        return new LockedProblemTarget($host, $problem);
    }
}
