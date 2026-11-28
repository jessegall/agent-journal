<?php

declare(strict_types=1);

namespace App\Problems;

use App\Problems\Enums\ProblemType;
use App\Problems\Sources\HostProblems;
use App\Problems\Sources\InstallationProblems;
use App\Problems\Values\LockedProblemSource;
use App\Problems\Values\ProblemSubject;

/**
 * Every source of problems: the subjects with a new problem, and the one source that checks each subject type.
 */
final readonly class ProblemSources
{
    public function __construct(private HostProblems $hosts, private InstallationProblems $installation) {}

    /**
     * @return iterable<ProblemSubject>
     */
    public function candidates(ProblemScanContext $scan): iterable
    {
        yield from $this->hosts->candidates($scan);

        yield from $this->installation->candidates($scan);
    }

    public function lockSubject(ProblemSubject $subject, ProblemScanContext $scan): LockedProblemSource
    {
        return match ($subject->type) {
            ProblemType::HostLink, ProblemType::HostQuiet, ProblemType::HostRelease => $this->hosts->lockSubject(
                $subject,
                $scan,
            ),
            ProblemType::InstallationService => $this->installation->lockSubject($subject, $scan),
        };
    }
}
