<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

use App\Problems\ProblemScanContext;
use App\Problems\Values\LockedProblemSource;
use App\Problems\Values\ProblemSubject;

/**
 * Where problems come from, such as the hosts or the updater's snapshot: it names the subjects that have a problem
 * and no active occurrence yet, in bounded batches, and checks any one subject under its lock, both against the same
 * frozen scan context.
 */
interface ProblemSource
{
    /**
     * The subjects with a problem now that have no active occurrence yet.
     *
     * @return iterable<ProblemSubject>
     */
    public function candidates(ProblemScanContext $scan): iterable;

    /**
     * Locks the subject for the command transaction and checks it by the same conditions as the candidates.
     */
    public function lockSubject(ProblemSubject $subject, ProblemScanContext $scan): LockedProblemSource;
}
