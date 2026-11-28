<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

use App\Problems\Values\ProblemCheck;
use App\Problems\Values\ProblemSubject;
use Carbon\CarbonImmutable;

/**
 * Where problems come from, such as the hosts or the updater's snapshot: it names its affected subjects in bounded
 * batches and checks any one subject on its own.
 */
interface ProblemSource
{
    /**
     * Checks for the subjects affected now, in bounded batches.
     *
     * @return iterable<ProblemCheck>
     */
    public function current(CarbonImmutable $now): iterable;

    /**
     * Verifies the named subject, even one the candidate query left out.
     */
    public function check(ProblemSubject $subject, CarbonImmutable $now): ProblemCheck;
}
