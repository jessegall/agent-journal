<?php

declare(strict_types=1);

namespace App\Problems;

use App\Problems\Sources\InstallationProblems;
use App\Problems\Values\ProblemCheck;
use App\Problems\Values\ProblemSubject;

/**
 * Every source of problems: the subjects with a new problem, and the one source that checks each subject type.
 */
final readonly class ProblemSources
{
    public function __construct(private InstallationProblems $installation) {}

    /**
     * @return iterable<ProblemSubject>
     */
    public function candidates(ProblemScanContext $scan): iterable
    {
        yield from $this->installation->candidates($scan);
    }

    public function lockSubject(ProblemSubject $subject, ProblemScanContext $scan): ProblemCheck
    {
        return $this->installation->lockSubject($subject, $scan);
    }
}
